# PowerASM

A self-hosted exhibition-space management system built with plain PHP 8 and MariaDB.
It combines secure authentication, a five-level role hierarchy, an approval workflow,
overlap-safe reservations, a month calendar, a calibrated floor-plan editor, exhibitor
registration, lucky-draw auctions and A4 contracts — plus user administration, an
activity log and CSV export — with no framework or Composer dependencies.

![Dashboard](docs/screenshots/dashboard.png)

## Highlights

- **Authentication** — Argon2id password hashing, CSRF protection on every
  state-changing request, login throttling, idle/absolute session timeouts, session
  fixation protection and hardened cookies.
- **Roles by priority** — Administrator › Manager › Contract › Register › Viewer. Capabilities
  are stored per role in the database and enforced on the server, not just hidden in
  the UI.
- **Reservation workflow** — requests, approvals, rejections, check-in, completion and
  cancellation, with a full audit trail.
- **Conflict protection** — a per-area database lock plus an overlap check prevents
  double bookings, even under concurrent requests.
- **Smart rules** — opening hours, capacity, minimum/maximum duration, advance-booking
  limit and same-day scheduling.
- **Calendar & dashboard** — month view with area colours, booking chips and contract
  chips (date, owner, m²) filterable by contract owner, today's schedule, pending
  approvals and a seven-day activity chart.
- **Floor plan editor** — upload a venue map, calibrate pixels-per-metre from a known
  distance, and draw rectangle exhibition areas with metre sizes.
- **Customer registration desk** — a full exhibitor form with customer types, company,
  address, contacts, accounting, 33 product categories, a 62-brand logo library, logo
  upload and a required Auction No. confirmation before saving.
- **Auctions & lucky draw** — create rounds, attach ready floor-plan areas, check
  exhibitors in by Auction No., and drive the draw from a full-screen stage view.
- **Contracts** — A4 exhibition-space contracts per area owner, with a pre-printed form
  code, drag-to-align positions and values-only or with-background printing.
- **Branding** — upload a workspace logo and set the name and tagline shown in the
  sidebar, sign-in page and error screens.
- **Administration** — areas, users, role/permission matrix, editable area-type price
  formulas, branding, activity log and CSV export of reservations.
- **Responsive UI** — custom CSS and vanilla JS; works offline, no CDN required.

| Reservations | Calendar |
| --- | --- |
| ![Reservations](docs/screenshots/reservations.png) | ![Calendar](docs/screenshots/calendar.png) |

![Floor plan editor](docs/screenshots/floorplan.png)

> Screenshots show sample data for illustration. Use the optional demo seed or create
> your own bookings.

## Current status

Snapshot of the local working copy on **2026-12-08**:

| Item | Value |
| --- | --- |
| Version | `0.5.35` (`config/config.php`) |
| Runtime | PHP 8.5.13, MariaDB 13.1.2 |
| Database | `local_ASM` — 16 tables, schema in `database/schema.sql` |
| End-to-end suite | 74 checks, 0 failures (verified against a clean install) |
| Accounts | 5 — the 4 seeded accounts plus `contract1` (Contract role) |
| Floor plan | 2016 Motor Expo map, calibrated at 8.08 px/m, 25 drawn areas (7 rented) |
| Customers | 1,000 legacy registration records imported |
| Contracts | 2 — one draft, one cancelled |
| Auctions | none created yet |

The local database has been in use since the seed was installed, so its passwords are
not the installer defaults listed below; the installer never resets existing accounts.

## Requirements

- PHP **8.1+** (developed and tested on PHP 8.5) with `pdo_mysql`, `mbstring`,
  `json`, `session` and `openssl` extensions. `storage/` and its `floorplans/`,
  `customer-logos/`, `branding/` and `contracts/backgrounds/` subdirectories must be
  writable by the web server user.
- MariaDB **10.4+** or MySQL **8.0+**. The local instance runs MariaDB 13.1.
- The database `local_ASM` and the credentials configured in `config/config.php`
  (defaults: user `deck`, password `0000`, host `127.0.0.1`, port `3306`).

The running version is shown at the bottom of the sidebar.

## Quick start

```bash
cd "/home/deck/Documents/www/PowerASM"

# 1. Create the tables, roles, permissions, accounts and sample areas.
php scripts/install.php

# 2. Start the development server.
php -S 127.0.0.1:8090 router.php

# 3. Open http://127.0.0.1:8090 and sign in.
```

If the database does not exist yet:

```bash
mariadb -u deck -p -e "CREATE DATABASE IF NOT EXISTS local_ASM CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

### Seeded accounts

| Username | Password | Role |
| --- | --- | --- |
| `admin` | `Admin@ASM2026` | Administrator |
| `manager` | `Manager@ASM2026` | Manager |
| `register` | `Register@ASM2026` | Register |
| `viewer` | `Viewer@ASM2026` | Viewer |

These passwords are the installer defaults; a database that has already been used in
production keeps its own passwords, because the installer never resets existing users.
The **Contract** role is seeded without an account — create one under **Users** when you
need it.

> Change these passwords after the first sign-in (profile page for your own account,
> **Users → Edit** for everyone else).

### Optional demo data

```bash
php scripts/install.php --demo   # only adds reservations when the table is empty
```

### Reset everything (destructive)

```bash
php scripts/install.php --fresh --force
```

## Roles and priority

| Priority | Role | What it can do |
| ---: | --- | --- |
| 40 | **Administrator** | Everything: users, roles, areas, branding, all reservations, approvals, deletions, export. |
| 30 | **Manager** | Approve/reject requests, create pre-approved bookings, edit/cancel any booking, manage areas, view users, roles and the activity log. |
| 25 | **Contract** | Customer registration, auctions and contracts; can cancel contracts. New bookings start as *pending*. |
| 20 | **Register** | Create bookings, edit/cancel own bookings, check guests in and complete them, view the full schedule. Bookings start as *pending*. |
| 10 | **Viewer** | Read-only access to the dashboard, reservations, calendar and areas. |

The effective permission matrix is visible in the app under **Roles & permissions**
(`roles.php`) and is seeded from `app/Permissions.php`. Administrators can change it
per role on that screen.

## How the workflow works

```text
pending ──approve──▶ approved ──check in──▶ checked in ──complete──▶ completed
   │                    │                       │
   ├────reject──▶ rejected                      │
   └────────────cancel──────────────────────────┘
```

- Managers and administrators create bookings that are **approved immediately**.
- Everyone else creates a **pending request** that a Manager/Administrator reviews.
- Rejections require a reason; cancellations may include one.
- A non-approver editing an approved booking sends it **back for approval**.
- Bookings that end without being completed are closed automatically on the next page
  load (`approved`/`checked_in` → `completed`).
- `pending`, `approved` and `checked_in` bookings reserve the time slot; `rejected`,
  `cancelled` and `completed` ones do not block new bookings.

Additional rules enforced by `App\Models\Reservation::assertSchedule()`:

- End must be after start; same calendar day only.
- Duration between `min_minutes` (15) and `max_hours` (12).
- Start inside the area's opening hours and within `advance_days` (365).
- Attendees between 1 and the area's capacity.
- Start time cannot be in the past.

## Branding

Administrators can open **Administration → Branding** to upload a company logo and set
the workspace name and tagline. A **Show the workspace name and tagline next to the logo**
option controls whether the text appears; turn it off to use a wide logo on its own. The
change applies to the sidebar, sign-in page and error screens immediately.

Branding is stored in `storage/app-branding.json`; uploaded logos live under
`storage/branding/` and are served through `branding-logo.php`.

## Viewport fit

The application frame fills the browser viewport: the sidebar, top bar and footer stay
in place while page content scrolls inside the main area. On desktop the floor-plan
workspace is sized to the available height so the map and side panels fit without
browser-page scrolling.

## Workspace layout

Use the chevron button at the left of the top bar to hide or show the sidebar and
give floor-plan editing more horizontal space. The choice is remembered in the browser.
The fullscreen button at the right of the top bar enters or exits browser fullscreen.
On the Floor plan page, **Hide panel** in the map toolbar hides the right settings panel
so the design canvas can use the full width; the choice is also remembered.

## Navigation

The sidebar is grouped by task and every item is permission-gated:

| Group | Pages |
| --- | --- |
| **Overview** | Dashboard |
| **Reservations** | Calendar, Customer records, Customer registration, Auctions, Contracts |
| **Spaces** | Areas, Floor plan |
| **Administration** | Area types, Branding, Users, Roles & permissions, Activity log |

A page the signed-in role cannot use is hidden from the sidebar and refused by the
server side (`require_permission()`), so the URL alone never grants access.

## Areas and renters

The **Areas** page (`areas.php`) starts with the **active floor plan**:

- every drawn floor-plan area with its dimensions and **m²**;
- the total exhibition area in m², shown in a highlighted summary with average
  area, rented/vacant totals and a rented-percentage ring;
- the **renter / owner** customer assigned to each area (company, registration
  number and auction), or *Vacant / unassigned*;
- the auction round an area is selected for (name, or `Auction #date time` when the
  round name is blank), with the customer's Auction No. underneath;
- a summary of assigned and vacant areas.

Dimensions are printed without trailing zeros, and any value that is not a whole
number (for example 51.02 m) is shown in **red** so odd sizes stand out.

Managers and administrators can assign a customer from the customer-registration
records using the **Area** and **Renter / owner** selectors at the top of the section
(the customer selector has a type-to-filter field). Only customers with an **Auction
No.** are available as renters; blank-auction legacy records must be given an Auction
No. first. Renter options are ordered as **Auction No. · Registration No. · Customer**
and the filter searches all three fields. Selecting *No customer / vacant* removes the
assignment. Register and Viewer roles see the list read-only. The page is focused on the
active floor plan; bookable spaces remain available to the reservation calendar.

![Areas and renters](docs/screenshots/areas-floorplan.png)

## Customer registration

`register.php` is the staff registration desk for exhibitors. It is available to
Administrator, Manager, Register and Contract roles (the same `reservations.create`
permission used for new bookings); the Viewer role is denied.

The form is split into numbered sections:

- **Customer type** — a dropdown: Car, Motorcycle, Accessories, Vehicle, Car display,
  Contractor or Other (with a description when Other is chosen).
- **Company** — Thai/English names, tax ID, customer number and optional logo.
- **Address and contact** — full address, phone, fax, email, website and two contacts.
  The Address section has partial-search autocomplete backed by the **zipcodes** table;
  typing part of a sub-district, district, province or postal code fills the four address
  fields. The JSON source can be loaded with `php scripts/import-zipcodes.php`; a normal
  installer run imports/refreshes it automatically.
- **Accounting & tax** — optional billing details with a *same as company* shortcut
  and a **Copy address from Address** button that copies only the address fields.
- **Product categories** — the 33 exhibition categories plus an Other description.
  Each selected category has an optional **Brand / product** field; these names are
  stored per category and shown on the customer record. When the brand matches one of
  the 62 car/motorcycle brands in the logo library, its logo is shown beside the field
  and on the customer record. Brand-logo PNGs have a transparent white background,
  including in floor-plan Logo mode. Legacy per-category product values are pre-filled
  when editing an imported record.

  Brand logos are trademarks of their respective owners and are sourced from the public
  Motor Expo exhibitor profiles; confirm permission before publishing them externally.
- **Sales & internal notes** — salesperson and internal notes.
- **Confirmation** — the sidebar contains the required **Auction No.** field.

The **Save registration** button stays disabled until an Auction No. is entered; the
server validates it again. Records can be edited from **Customer records** or the record
detail page. On edit, the existing Auction No. is loaded into the field, remains
visible, and is rejected if the same number belongs to another registration. The database
also enforces a unique non-empty Auction No. Registration numbers use the exhibition format:

```text
YY-R-ID
69-4-005746   (Thai year 2569 -> 69, random 4, database auto ID 5746 padded to 005746)
```

The auto-increment ID in `customer_registrations` is used directly, so the ID portion
always matches the saved row. Imported legacy records keep their original numbers.
Customer types still have their group codes stored separately for reporting, but the
group code is no longer part of newly generated registration numbers. The record is
saved with the current staff member, and the latest six records are shown in the sidebar.
Logos are stored under `storage/customer-logos/` and served through the authenticated
`customer-logo.php` endpoint.

![Customer registration](docs/screenshots/customer-registration.png)

![Brand logo library](docs/screenshots/brand-logos.png)

## Auctions and lucky draw

**Auctions** (`auctions.php`, under *Reservations* → *Auctions*) manages lucky-draw
rounds. **Declare winner** accepts the winning Auction No. after a confirmation prompt and
assigns the round's ready areas to that customer — this changes the area owner, so the
confirmation is required. The winner must already be on the lucky-draw list; the previous
winner, if any, returns to the waiting list. A blank auction name is saved as
**Auction #date time** (for example `Auction # Dec 13, 19:45`), and older rounds with an
empty name display the same fallback. Create a round, select one or more **unowned** floor-plan areas that are ready for auction
(the ready-area list can be filtered by area name or owner), then check customers in by entering their **Auction No.** The customer must already
exist in Customer records. Each round keeps its own waiting list, prevents the same
Auction No. from being added twice, and can be closed or reopened. **Stage view** opens a
dark full-screen display (`auction-stage.php`) with the selected areas and waiting
customers; it refreshes every 15 seconds for the lucky draw. Once a winner is declared it
announces them in a large panel and lists only the remaining waiting customers.

## Contracts

**Contracts** (`contracts.php`, under *Reservations* → *Contracts*) creates A4
exhibition-space contracts for areas that already have an owner. Choose the **area owner
first**, then select each available area one by one or use **Select all available**. Only
the selected areas are included; other areas owned by the same company remain available
for separate contracts. Contracts can also be started from the contract icon in the Areas
table. The company signing the contract can be a different customer or holding company
from the area owner; the contract-customer dropdown has a type-to-filter field that
narrows the list by company name (or Auction No.). The **Contract person** field (the undersigned, “ข้าพเจ้า”) is
prefilled from the customer's first contact and prints on the line above the company
name; edit it in **Contract customer**. A **Pre-printed form code** can be stored with each contract for
tracking the physical carbon form. **Open A4 preview & align** opens a dedicated
full-page A4 workspace (`contract-preview.php`) with zoom controls (50–250%) and
scrolling. Drag any value on the preview, or use the arrow keys after focusing it, to
align the printout with a pre-printed carbon form. **Move all** shifts every field
together — drag anywhere on the sheet (or use the arrow keys). **Save positions** saves one **global** field layout, shared by every user and every
contract. Only an administrator can change it (the button is hidden and the POST is
refused for other roles); it is stored in `storage/contract-layout.json` so it survives
without a schema change. Saving it also rewrites the stored layout of **every existing
contract**, so their saved schema matches what is printed.

When printing, each user can set a **print offset in millimetres — X and Y separately**
(e.g. `-2` = move 2 mm left, `3` = move 3 mm down) to correct an old or imprecise
printer. The offset is remembered on their user account and shifts the whole sheet.

**Contract date option** — choose how the date prints: **Thai** (`1 ธ.ค. 2569`),
**English** (`Dec 1, 2026`) or **Custom** (any text, e.g. for a special signing day). The
editor and the create form show a live preview of the printed date; a custom style needs
its text. Existing contracts keep their stored date until saved again.

**Preview with background** (`contract-preview.php?id=…&view=1`) shows the finished
contract over the scanned form on screen — read-only, with zoom, and without any print
step. **A4 preview & align** opens the same sheet in editing mode where values can be
dragged and the positions saved.

### Area type and price calculation

Step 3 of the create form asks for the **area type**. The type comes from the SRS
`tb_area_type` table and supplies the price per m² plus the split of the booked area into
full-price, half-price and free parts:

| Code | Type | Full | Half | Free | ฿/m² |
| --- | --- | ---: | ---: | ---: | ---: |
| 1.1 | Commercial focus (booths H,M,V) | 70% | 25% | 5% | 18,900 |
| 2.1 | Hall areas (3,000+ cars) | 60% | 35% | 5% | 23,000 |
| 2.2 | Hall areas (1,000–2,999 cars) | 55% | 40% | 5% | 23,000 |
| 3.1 | Display focus 1 (500–999 cars) | 50% | 25% | 25% | 23,000 |
| 3.2 | Display focus 2 (100–499 cars) | 40% | 25% | 35% | 23,000 |
| 3.3 | Display focus 3 (1–99 cars) | 30% | 25% | 45% | 23,000 |
| 3.4 | Display focus 4 (under 50 cars) | 20% | 25% | 55% | 22,000 |
| 1.2 | Commercial focus – Lobby (S,U,X,Y) | 70% | 25% | 5% | 21,500 |
| SP | Sponsor | 100% | 0% | 0% | 6,000 |

Administrators can change these formulas under **Administration → Area types**: the
description, the full/half/free percentages (they must add up to 100) and the price per
m². Saved contracts keep their stored amounts; new contracts and contracts recalculated
in the editor use the current formula.

Areas are measured from the floor plan and rounded to one decimal (the precision shown
in the area chips), so the contract's area size always equals the sum of the selected
areas — A02 (1,075.0 m²) plus A02. (225.0 m²) is 1,300.00 m², not 1,299.98. Re-saving a
contract re-measures its linked areas.

The calculation follows the old SRS formula (`srs_contract_edit.php`):

1. every part is a percentage of the total booked m²;
2. full-price part × price, half-price part × price × 0.5, free part × 0;
3. the **other discount** is subtracted from the full-price amount;
4. the special discounts are applied one after another on the remainder — booked on the
   event date (15%), returning customer (10%), then any extra %;
5. net = all parts − all discounts, VAT = net × 7%, total = net + VAT.

The amounts are stored with the contract and fill the printed rows (display = free,
other = half price, commercial = full price, then the discount, net, VAT and total
values). The create page previews the quote live; the server recalculates before saving,
so the stored figures always match the formula. The contract editor offers the same type
selector to recalculate an existing contract, or **Manual amounts** to type the figures
by hand.

Print **values only** when using pre-printed carbon forms, or **with background** when
printing the scanned form on plain paper. **Print PDF** builds the A4 file on the server
(FPDF, with the bundled Thai font), applies your print offset, and opens the PDF ready to
print. **Only an administrator can replace the contract background** (the upload field is
hidden for other roles); scans are kept under `storage/contracts/backgrounds/` and served
by `contract-background.php`.

Administrator, Manager and the **Contract** role can cancel a contract. Cancelled
contracts remain visible as read-only records. Register and Viewer roles cannot cancel.

## Customer records and legacy import

**Customer records** (`registrations.php`) is the searchable list for registration
staff. Search by registration number, company, auction, tax ID, customer number or
contact, filter by customer type, or switch on **Only auction** to list just records with
a non-empty Auction No. Filters combine and persist while paging. Each row shows the
uploaded company logo, or the matching car-brand logo when no company logo is uploaded,
with an initials fallback. Open a record for the full company, accounting, product and
sales details. Viewer access is denied.

![Customer records](docs/screenshots/customer-records.png)

The legacy data in `storage/customer.json` can be imported with:

```bash
php scripts/import-customers.php --dry-run
php scripts/import-customers.php
```

The importer is idempotent (existing registration numbers are skipped), preserves the
old registration numbers and dates, derives the customer type/group from the registration
number, and maps:

- `reg_company_*`, `reg_addr_*`, contacts and tax fields to the new columns.
- `acc_*` accounting fields.
- `product_category_selected` and the 33 pipe-separated `product_detail` slots to
  categories plus per-category product names, shown on the record page.
- `source = legacy` so imported records are labelled separately.

Customer passwords and logo bytes (which were not present in the legacy file) are not
imported. Old records without an auction code remain viewable with `—` displayed; they
must be given a unique Auction No. before they can be saved, and every new or edited
record requires one.

### Replacing from the legacy database

To replace the live registrations with the registration-desk table
`local_mtxsrs.tb_customer` (only rows whose `reg_status` is not `X`):

```bash
php scripts/import-customers-db.php --dry-run
php scripts/import-customers-db.php --replace
```

The current table is copied to `customer_registrations_backup_<timestamp>` first, and
every area, contract and auction reference is remapped to the matching legacy customer
(the legacy `cid` embedded in the old registration number, verified against the company
name or tax ID). Rows without a registration number are skipped and reported.

![Customer record detail](docs/screenshots/customer-record.png)

## Floor plan manager

The **Floor plan** screen (`floorplan.php`, under *Spaces*) overlays exhibition areas on
an uploaded venue map.

If the map is not calibrated, a warning is shown and adding or editing areas is
disabled. Map settings and the Calibrate tool remain available; editing unlocks as
soon as the floor plan has a valid scale.

**Areas** is a compact horizontal toolbar along the bottom of the map. Its left/right
arrows scroll the area cards; clicking a card selects it and centres the map on that area
(zooming in when the whole map is fitted). The right side opens only when an area is
selected for editing/viewing. **Map & scale** opens from the gear button in the map
toolbar. The right-hand panel behaves like an accordion: opening one section collapses the
others to a compact header bar. Selecting an area opens the editor and collapses the
other panels automatically. Replacing the background resets calibration; the merged Map &
scale panel opens in Calibrate mode so the new image can be given the correct real-world
scale before drawing.

An area with a renter/owner assigned can be moved **only while it is open in the
Selected area editor** — drag the focused area on the map. Direct map dragging and
**Align all** remain blocked, and resizing is locked until the owner is removed. The
editor disables Width/Height; label, colour, note and renter can still be edited. Set the
renter to **Vacant / no renter** to unlock resizing. Assigned area labels also show the
owner name on the map, and the Areas on the map list shows the full owner under each area.
With an area open in the editor, the **arrow keys nudge it by 1 px** and **Shift + arrow**
by 10 px; the final position is saved automatically. Areas are filled solid white with a neutral grey outline. The map no longer uses per-area or owner colours: every area has the same
neutral grey outline. An area **with an owner** (auction winner or any assigned owner)
uses the **Auction** border colour, and an area in a non-cancelled contract uses the
**Contract** border colour — contract wins if the area is both. Both colours are chosen
in the map toolbar and remembered per floor plan. Area cards in the bottom strip turn
**red** when one of their dimensions is not a whole number. Every area shows its label, and labels are always
stored and drawn in capitals; the font shrinks to fit the longest word, wraps onto up to
two lines, and only falls back to an ellipsis when even that will not fit. Owner names
and measured dimensions need a little more room, so they appear under the label once the
area is wide enough. The toolbar **Logo** switch replaces owner names with the
owner's uploaded company logo, or the matching car-brand logo, and remembers the choice
per floor plan. Areas without a logo keep their owner name. While an area is dragged, the outline alone
moves and the label, owner name and owner logo are hidden; they are re-rendered inside the
area once the update completes. Arrow nudging moves the visible content with the outline.


1. **Upload the draft map** in *Map settings* (JPG, PNG or WebP up to 10 MB).
2. **Calibrate the scale.** Choose *Calibrate*, click the two ends of a known distance
   on the map (for example a 9.5 m booth), enter the real length in metres and save.
   The **Known distance (m)** field shows the calculated px/m live. When a calibration
   line already exists, change that value and use **Recalculate scale** without drawing
   the line again. All measurements then display in metres and square metres.
3. **Draw areas.** Pick *Create Area* and drag, then give the shape a label, colour and
   note. In the Selected area editor,
   **Split area** divides an existing area into 2–20 equal parts, either vertically
   (left/right) or horizontally (top/bottom); every part keeps the renter, colour and
   note. Each area can store
   **Width and Height in metres** as properties
   (use *Use measured size* to copy the calibrated measurement, or type the real booth
   dimensions). When the map is calibrated, changing Width/Height and saving **resizes
   the outline from its top-left**, previews the calculated area in the editor, and
   shows the new m² in the confirmation. Dimensions that would extend outside the map
   are rejected. Afterwards, **drag any area on the map to reposition it**; a simple
   click (without dragging) opens its details and reveals a **resize handle at the
   bottom-right corner** — drag it to resize the outline. Clicking or double-clicking
   another area switches the selection and automatically closes the previous editor
   (discarding unsaved edits).
4. **Change the background and align.** When you replace the map image, its
   calibration is cleared, the editor asks you to calibrate the new image, and area
   editing stays locked until that is done. Existing areas are rescaled by default
   (uncheck *Rescale existing areas* to keep them in place). After calibrating, use
   **Align all** to shift every area together, then release to save. You can re-enter
   this mode any time with the *Align all / Align areas* button.

   **Navigating the map:** use + / − to zoom, up to **500%**. Dragging the map — including
   dragging over an area — pans the view by default. Click **Move area** in the toolbar
   to switch drag behaviour to moving areas, then click it again to return to map
   panning. Scrollbars also appear when zoomed in.

   **Background switch:** the **Background** toggle in the top map toolbar hides or
   shows the uploaded map image while keeping all drawn areas, labels and resize handles
   visible. The preference is remembered per browser.

   Moving, resizing or aligning an area saves in place without reloading or resetting
   the zoom and pan position; a short **“Update complete”** message confirms the save.
   Saving a **newly drawn** area works the same way: it is inserted in place, the editor
   closes, and the map returns to the same zoom and pan position.

   **Create an area from width/height:** double-click empty map space. The clicked point
   becomes the rectangle's **top-left corner**. Enter the width and height in metres,
   choose the **Reference scale** — an existing area whose Width and Height are stored,
   or the map calibration — then review the pixel size, bottom-right corner and summary
   and click **Create area** to confirm. The area is created in place without resetting
   zoom/pan and opens in the editor. If no reference area has dimensions yet and the map
   is not calibrated, the dialog explains that a reference scale is required first.
5. **Use the result.** Viewers and Register staff see the same map read-only; clicking
   an area shows its label, dimensions and notes. Managers can also change the
   **Renter / owner** from the Selected area editor; the customer selector has a
   type-to-filter field and saves with the area.

Permissions: `areas.view` opens the map; `areas.manage` (Administrator, Manager) can
upload, calibrate, draw, edit and remove shapes. Images are stored in
`storage/floorplans/` — blocked from direct web access — and served through the
authenticated `floorplan-image.php` endpoint. Replacing the map image automatically
rescales all existing shapes.

![Floor plan with a sample drawn area](docs/screenshots/floorplan-drawn.png)

> This working copy already has the supplied **2016 Motor Expo** map uploaded and
> calibrated (8.08 px/m from a 50 m reference), with 25 areas drawn on it. Delete the
> areas you do not need, or use *Map settings → Remove map* to start fresh.

## Project structure

```text
├── index.php, login.php, logout.php        # redirect, sign-in and sign-out
├── dashboard.php                           # overview & KPIs
├── calendar.php                            # month calendar
├── reservations.php                        # list, search and filters
├── reservation-edit.php                    # create / edit booking
├── reservation-view.php                    # booking detail & workflow
├── reservation-action.php                  # approve / reject / check-in / complete / cancel / delete
├── areas.php, area-edit.php, area-action.php
├── floorplan.php                           # floor plan editor (upload, calibrate, draw)
├── floorplan-image.php                     # authenticated map image endpoint
├── register.php                            # exhibitor registration desk
├── registrations.php                       # customer records list
├── registration-view.php                   # customer record detail
├── address-search.php                      # zipcode autocomplete endpoint
├── customer-logo.php, brand-logo.php       # customer logo (auth) / brand mark endpoints
├── auctions.php, auction-new.php, auction.php, auction-stage.php
├── contracts.php, contract-new.php, contract.php
├── contract-pdf.php                        # server-side A4 PDF (FPDF + Thai font)
├── contract-preview.php                    # A4 drag-to-align preview
├── contract-print.php                      # values-only / with-background printout
├── contract-background.php                 # contract form scan endpoint
├── area-types.php                          # administrator: area type price formulas
├── users.php, user-edit.php                # administrator user management
├── roles.php                               # role ladder & permission matrix
├── branding.php, branding-logo.php         # workspace logo, name and tagline
├── activity.php                            # audit trail
├── profile.php                             # own details & password
├── export.php                              # CSV export (filter-aware)
├── router.php                              # dev-server router and internal-path guard
├── app/
│   ├── bootstrap.php                       # config, autoloader, session, headers
│   ├── Database.php                        # PDO wrapper + transactions
│   ├── Auth.php                            # login, throttling, permissions
│   ├── Permissions.php                     # permission catalogue
│   ├── Validator.php, View.php, Csrf.php, Flash.php, Audit.php
│   ├── helpers.php, icons.php
│   └── Models/{Role, User, Area, Reservation, Floorplan, Auction, Contract,
│               CustomerRegistration, Branding, BrandLogo, Zipcode}.php
├── views/                                  # layouts, partials and page templates
├── assets/{css,js,img}/                    # app.css, app.js, floorplan.js, contract*.js, favicon
├── storage/
│   ├── floorplans/                         # uploaded venue maps (not web-accessible)
│   ├── customer-logos/                     # exhibitor company logos
│   ├── brand-logos/ + brand-logos.json     # 62 car/motorcycle brand marks
│   ├── branding/ + app-branding.json       # workspace logo and text settings
│   ├── contracts/backgrounds/              # scanned contract forms
│   ├── tb_zipcode-1.json                   # Thai postcode source data
│   └── customer.json                       # legacy exhibitor export for import
├── lib/fpdf/                               # bundled FPDF + Angsana New Thai font
├── config/config.php                       # credentials & settings
├── database/schema.sql                     # schema reference
├── scripts/
│   ├── install.php                         # installer / seeder
│   ├── import-customers.php                # legacy exhibitor import
│   ├── import-zipcodes.php                 # postcode import
│   └── db-check.php                        # connection check
├── tests/smoke.php                         # end-to-end test suite
└── docs/screenshots/                       # documentation images
```

## Configuration

All settings live in `config/config.php`. The database connection is the editable
`db` block near the top of that file:

```php
'db' => [
    'host' => '127.0.0.1',
    'port' => 3306,
    'name' => 'local_ASM',
    'user' => 'deck',
    'pass' => 'your-password',
    'charset' => 'utf8mb4',
],
```

Change those values for your MariaDB server, then verify the connection with:

```bash
php scripts/db-check.php
```

Environment variables can still override the same values for isolated tests or
container deployments:

| Variable | Default | Purpose |
| --- | --- | --- |
| `ASM_ENV` / `ASM_DEBUG` | `development` / `1` | Environment and error display. Set `production` / `0` when deploying. |
| `ASM_TIMEZONE` | `Asia/Bangkok` | PHP and database session timezone. |
| `ASM_BASE_PATH` | *(auto)* | Web path the app is served from; leave empty to auto-detect. |
| `ASM_DB_HOST` / `ASM_DB_PORT` | `127.0.0.1` / `3306` | MariaDB host and port. |
| `ASM_DB_NAME` / `ASM_DB_USER` / `ASM_DB_PASS` | `local_ASM` / `deck` / `0000` | Database credentials. |
| `ASM_DB_CHARSET` | `utf8mb4` | Connection character set. |
| `ASM_SESSION_NAME` | `asm_session` | Session cookie name. |
| `ASM_SESSION_IDLE` | `120` | Idle timeout in minutes. |
| `ASM_SESSION_MAX` | `12` | Maximum session age in hours. |
| `ASM_LOGIN_MAX_ATTEMPTS` / `ASM_LOGIN_WINDOW` | `6` / `15` | Login throttling. |
| `ASM_PASSWORD_MIN` | `8` | Minimum password length. |
| `ASM_RESERVATION_MIN_MINUTES` / `ASM_RESERVATION_MAX_HOURS` | `15` / `12` | Duration limits. |
| `ASM_RESERVATION_ADVANCE_DAYS` | `365` | How far ahead a booking may be made. |
| `ASM_CHECKIN_EARLY` | `60` | Minutes before the start time that check-in opens. |
| `ASM_COOKIE_SECURE` | `0` | Force the Secure cookie flag (automatic on HTTPS). |

## Database

| Table | Purpose |
| --- | --- |
| `roles` | Role name, slug and priority (40/30/25/20/10). |
| `role_permissions` | Permission slugs granted to each role. |
| `users` | Accounts, Argon2id hashes, role, status, last sign-in. |
| `areas` | Bookable spaces, capacity, opening hours, colour, active flag. |
| `floorplans` | Uploaded map image, pixel dimensions, real size, scale and calibration. |
| `floorplan_shapes` | Drawn areas (JSON pixel points), labels, colours, optional renter links, width/height in metres. |
| `reservations` | Bookings, status, timestamps and approval/cancellation metadata. |
| `customer_registrations` | Exhibitor records: company, address, contacts, accounting, products, logo, unique Auction No. |
| `contracts` | A4 contracts with owner/signer, pre-printed form code, background, saved field positions and the area-type price calculation (`area_type_code`, `total_sqm`, `price_per_sqm`, `pricing_json`). |
| `area_types` | Contract price formulas: full/half/free percentages and price per m² per area type. |
| `contract_areas` | Areas covered by each contract. |
| `auctions` | Lucky-draw rounds and their open/closed state. |
| `auction_areas` | Floor-plan areas attached to a round. |
| `auction_entries` | Waiting list of checked-in Auction No. per round. |
| `activity_log` | Append-only audit trail with actor and IP. |
| `login_attempts` | Throttling data (successful and failed attempts). |
| `zipcodes` | Thai postcode/district/province data for address autocomplete. |

Backup example:

```bash
mariadb-dump -u deck -p local_ASM > "backup-asm-$(date +%F).sql"
```

## Security notes

- Every query uses prepared statements; table/column names come from code only.
- All output is escaped with `e()`; user-provided values are never echoed raw.
- Every POST requires a session-bound CSRF token; forms are rejected with `419`
  otherwise.
- Passwords use `PASSWORD_ARGON2ID`; hashes are re-hashed automatically when policies
  change.
- Login is throttled per username and IP; attempts are recorded.
- Session cookies are `HttpOnly`, `SameSite=Lax`, `Secure` on HTTPS; IDs are
  regenerated on login.
- Security headers include CSP, `X-Frame-Options: DENY`, `nosniff` and a strict
  referrer policy.
- `/app`, `/config`, `/database`, `/lib`, `/scripts`, `/storage`, `/tests` and `/views`
  are blocked by `.htaccess` and by the development router. Each internal folder also
  carries its own `Require all denied` rule, so the block holds when the app is served
  from a subdirectory. `README.md`, `router.php` and `*.sql`/`*.md`/`*.ini`/`*.log`/
  `*.sh` files are refused too.
- Uploads are validated by MIME type and kept out of direct web reach.
  `floorplan-image.php`, `customer-logo.php` and `contract-background.php` require a
  signed-in user with the matching permission; `branding-logo.php` and `brand-logo.php`
  are public because they only serve the workspace logo and trademark brand marks.

### Production checklist

1. Change every seeded password and remove unused accounts.
2. Set `ASM_ENV=production` and `ASM_DEBUG=0` (hide stack traces).
3. Serve over HTTPS; consider `ASM_COOKIE_SECURE=1`.
4. Keep `config/config.php` out of backups/version control or move credentials to
   environment variables.
5. Point the web server's document root at this folder and keep `AllowOverride All`
   (or block the internal directories in the vhost).
6. Schedule database backups and monitor `activity_log`.

## Testing

Start the development server, then run the end-to-end suite:

```bash
php -S 127.0.0.1:8123 router.php
php tests/smoke.php http://127.0.0.1:8123
```

The suite performs **74 checks** covering login, CSRF enforcement, all four seeded
roles, approval/rejection/check-in/completion, overlap rejection, calendar, export, the
floor plan permissions, user management, self-protection and logout. It creates a
temporary area, users and bookings, then removes them again. The Contract role, auctions
and contracts are not yet covered by the suite.

Run the suite against the real `local_ASM` database only when the seeded passwords are
still in place. Otherwise install a scratch database and run the server and the suite
against it (the server command and the test command run in separate terminals):

```bash
mariadb -u deck -p -e "CREATE DATABASE asm_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
ASM_DB_NAME=asm_test php scripts/install.php
ASM_DB_NAME=asm_test php -S 127.0.0.1:8123 router.php
ASM_DB_NAME=asm_test php tests/smoke.php http://127.0.0.1:8123
```

Lint every PHP file:

```bash
find . -name '*.php' -print0 | xargs -0 -n1 php -l
```

## Publishing

The test site at <http://localhost/PowerASM/> is a published copy of this checkout:

```text
/home/deck/Documents/www/powerplayx.com/PowerASM
```

That directory is the local Apache document root (`DocumentRoot` in
`/etc/httpd/conf/httpd.conf`) and PHP runs through PHP-FPM. Publish after every change:

```bash
php scripts/publish.php              # copy changed files + flush PHP's cache
php scripts/publish.php --dry-run    # list changes without writing
php scripts/publish.php --prune      # also delete files removed from this checkout
```

The publisher mirrors the application with `rsync` and deliberately keeps the live
uploads, which only exist on the server:

- `storage/app-branding.json`
- `storage/branding/`
- `storage/customer-logos/`
- `storage/floorplans/`
- `storage/contracts/`

It restores the group-writable bit on `storage/` and its upload directories so PHP-FPM
can keep saving uploads, and makes every published file world-readable (`chmod -R a+rX`)
— a file saved with mode `600` would otherwise return `403` to the browser.

After copying, the script asks PHP-FPM to drop its compiled scripts through a one-shot,
token-protected probe, so refreshing the browser shows the new code immediately instead
of waiting out `opcache.revalidate_freq` (180 s). Skip that with `--no-flush`.

Overrides: `ASM_PUBLISH_TARGET` / `--target=/path` for the directory and
`ASM_PUBLISH_URL` / `--url=http://host/path/` for the URL used to flush the cache.

## Versioning and releases

The app version lives in `config/config.php` (`app.version`, currently **0.5.0**). It is
shown at the bottom of the sidebar and is used to cache-bust the CSS/JS. Bump it for every
published update:

```bash
php scripts/release.php               # bump + publish + commit + tag + push
```

Each update gets the next patch (`0.5.0 → 0.5.1 … → 0.5.99 → 0.6.0`): every 100
updates the minor number rises by 0.1 and the patch returns to 0. The individual steps are
`php scripts/version-bump.php`, `php scripts/publish.php`, then
`git add -A && git commit -m "PowerASM 0.5.1" && git tag v0.5.1`.

The source is kept in a **private** GitHub repository (`PowerASM`, powerplayx@gmail.com).
`config/config.php` is intentionally ignored by git: copy `config/config.example.php` to
`config/config.php` and fill in the database credentials after cloning.

## Troubleshooting

| Symptom | Fix |
| --- | --- |
| “Cannot connect to the database” | Confirm MariaDB is running and `local_ASM` exists; run `php scripts/install.php`. |
| Blank page / 500 | Check `ASM_DEBUG=1` or the PHP error log; run the linter. |
| Login says “Too many failed attempts” | Wait for the throttle window (15 minutes) or clear `login_attempts`. |
| Times look wrong | Set `ASM_TIMEZONE` and ensure the database server uses the same zone; PHP sets the session timezone automatically. |
| 404 on `/app/...` | Expected: internal paths are blocked. |
| CSS not updating | Bump `app.version` in `config/config.php` (cache-busting query string). |
| Map upload fails with 419 | The upload exceeded `post_max_size`. Raise `upload_max_filesize`/`post_max_size`; PHP's built-in server ignores `.user.ini`, so start it with `php -d upload_max_filesize=10M -d post_max_size=12M -S …`. |
| Map image is blank | Make sure `storage/floorplans` exists and is writable by PHP, then check the image endpoint while signed in. |

---

© 2026 Area Smart Reservation · PowerASM 0.5.35 · Built for the local `local_ASM` MariaDB instance.
