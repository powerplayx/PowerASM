/**
 * Customer registration form helpers.
 *
 * Keeps optional "Other" fields, the accounting copy shortcut, the logo preview
 * and the Auction No. save gate in sync without any external library.
 */
(function () {
    'use strict';

    var form = document.getElementById('registration-form');
    if (!form) {
        return;
    }

    var customerType = document.getElementById('customer_type');
    var otherTypeField = document.getElementById('customer-type-other-field');
    var groupCode = document.getElementById('reg-group-code');
    var otherProduct = document.querySelector('input[name="product_categories[]"][value="33"]');
    var otherProductField = document.getElementById('product-other-field');
    var productCategoryInputs = form.querySelectorAll('input[name="product_categories[]"]');
    var accountingSame = document.getElementById('accounting_same');
    var copyAccountAddress = document.getElementById('copy-account-address');
    var copyAccountAddressStatus = document.getElementById('copy-account-address-status');
    var addressSearch = document.getElementById('address-search');
    var addressSearchResults = document.getElementById('address-search-results');
    var addressSearchStatus = document.getElementById('address-search-status');
    var addressSearchUrl = addressSearch ? (addressSearch.getAttribute('data-address-search-url') || '') : '';
    var addressSearchTimer = null;
    var addressSearchController = null;
    var addressSearchActive = -1;
    var addressSearchItems = [];
    var logoInput = document.getElementById('logo');
    var logoPreview = document.getElementById('reg-logo-preview');
    var auctionInput = document.getElementById('auction_no');
    var saveButton = document.getElementById('registration-save');
    var objectUrl = null;

    function updateCustomerType() {
        if (customerType && otherTypeField) {
            otherTypeField.hidden = customerType.value !== 'other';
        }

        if (groupCode) {
            var option = customerType && customerType.selectedOptions.length
                ? customerType.selectedOptions[0]
                : null;
            groupCode.textContent = option && option.getAttribute('data-code')
                ? option.getAttribute('data-code')
                : '—';
        }
    }

    function syncProductBrandFields() {
        productCategoryInputs.forEach(function (checkbox) {
            var field = form.querySelector('[data-brand-category="' + checkbox.value + '"]');
            if (!field) {
                return;
            }
            var input = field.querySelector('input[name^="product_brands"]');
            field.hidden = !checkbox.checked;
            if (input) {
                input.disabled = !checkbox.checked;
            }
        });
    }

    function toggleOtherProduct() {
        if (!otherProduct || !otherProductField) {
            return;
        }
        otherProductField.hidden = !otherProduct.checked;
    }

    var copyMap = {
        acc_company_name_th: 'company_name_th',
        acc_company_name_en: 'company_name_en',
        acc_address_no: 'address_no',
        acc_address_building: 'address_building',
        acc_address_floor: 'address_floor',
        acc_address_village: 'address_village',
        acc_address_moo: 'address_moo',
        acc_address_soi: 'address_soi',
        acc_address_road: 'address_road',
        acc_address_sub_district: 'address_sub_district',
        acc_address_district: 'address_district',
        acc_address_province: 'address_province',
        acc_address_country: 'address_country',
        acc_address_postal_code: 'address_postal_code',
        acc_tax_id: 'tax_id',
        acc_customer_no: 'customer_no',
        acc_contact_name: 'contact1_name',
        acc_contact_position: 'contact1_position'
    };

    function closeAddressResults() {
        if (addressSearchResults) {
            addressSearchResults.hidden = true;
            addressSearchResults.innerHTML = '';
        }
        if (addressSearch) {
            addressSearch.setAttribute('aria-expanded', 'false');
            addressSearch.removeAttribute('aria-activedescendant');
        }
        addressSearchActive = -1;
        addressSearchItems = [];
    }

    function chooseAddress(item) {
        var targets = {
            address_sub_district: item.tambol,
            address_district: item.amphur,
            address_province: item.province,
            address_postal_code: item.zipcode,
            address_country: 'Thailand'
        };

        Object.keys(targets).forEach(function (name) {
            var field = form.querySelector('[name="' + name + '"]');
            if (field) {
                field.value = targets[name];
                field.dispatchEvent(new Event('input', { bubbles: true }));
                field.dispatchEvent(new Event('change', { bubbles: true }));
            }
        });

        if (addressSearchStatus) {
            addressSearchStatus.textContent = 'Address set: ' + item.tambol + ', ' + item.amphur + ', ' + item.province + ' ' + item.zipcode + '.';
        }
        if (addressSearch) {
            addressSearch.value = '';
        }
        closeAddressResults();
    }

    function setAddressActive(index) {
        if (!addressSearchResults) {
            return;
        }
        var buttons = addressSearchResults.querySelectorAll('.address-result');
        buttons.forEach(function (button, buttonIndex) {
            var active = buttonIndex === index;
            button.classList.toggle('is-active', active);
            button.setAttribute('aria-selected', active ? 'true' : 'false');
        });

        addressSearchActive = index;
        if (addressSearch && index >= 0 && buttons[index]) {
            addressSearch.setAttribute('aria-activedescendant', buttons[index].id);
        } else if (addressSearch) {
            addressSearch.removeAttribute('aria-activedescendant');
        }
    }

    function renderAddressResults(results) {
        if (!addressSearchResults) {
            return;
        }

        addressSearchResults.innerHTML = '';
        addressSearchItems = results;
        addressSearchActive = -1;

        if (results.length === 0) {
            addressSearchResults.hidden = true;
            if (addressSearch) {
                addressSearch.setAttribute('aria-expanded', 'false');
            }
            if (addressSearchStatus) {
                addressSearchStatus.textContent = 'No matching address found.';
            }
            return;
        }

        results.forEach(function (item, index) {
            var button = document.createElement('button');
            button.type = 'button';
            button.className = 'address-result';
            button.id = 'address-result-' + index;
            button.setAttribute('role', 'option');
            button.setAttribute('aria-selected', 'false');
            button.setAttribute('tabindex', '-1');

            var strong = document.createElement('strong');
            strong.textContent = item.tambol;
            var small = document.createElement('small');
            small.textContent = item.amphur + ' · ' + item.province + ' · ' + item.zipcode;

            button.appendChild(strong);
            button.appendChild(small);
            button.addEventListener('click', function () {
                chooseAddress(item);
            });

            addressSearchResults.appendChild(button);
        });

        addressSearchResults.hidden = false;
        if (addressSearch) {
            addressSearch.setAttribute('aria-expanded', 'true');
        }
    }

    function searchAddress() {
        if (!addressSearch || !addressSearchStatus || !addressSearchUrl || !window.fetch) {
            return;
        }

        var query = addressSearch.value.trim();
        if (query.length < 2) {
            closeAddressResults();
            addressSearchStatus.textContent = 'Type at least 2 characters to search.';
            return;
        }

        if (addressSearchController && addressSearchController.abort) {
            addressSearchController.abort();
        }
        addressSearchController = window.AbortController ? new AbortController() : null;

        fetch(addressSearchUrl + '?q=' + encodeURIComponent(query), {
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
            signal: addressSearchController ? addressSearchController.signal : undefined
        })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('Address search failed');
                }
                return response.json();
            })
            .then(function (data) {
                if (addressSearch.value.trim() !== query) {
                    return;
                }
                renderAddressResults(Array.isArray(data.results) ? data.results : []);
            })
            .catch(function (error) {
                if (error && error.name === 'AbortError') {
                    return;
                }
                closeAddressResults();
                if (addressSearchStatus) {
                    addressSearchStatus.textContent = 'Address search is unavailable. Enter the address manually.';
                }
            });
    }

    var addressCopyMap = {
        acc_address_no: 'address_no',
        acc_address_building: 'address_building',
        acc_address_floor: 'address_floor',
        acc_address_village: 'address_village',
        acc_address_moo: 'address_moo',
        acc_address_soi: 'address_soi',
        acc_address_road: 'address_road',
        acc_address_sub_district: 'address_sub_district',
        acc_address_district: 'address_district',
        acc_address_province: 'address_province',
        acc_address_postal_code: 'address_postal_code',
        acc_address_country: 'address_country'
    };

    function copyAddressToAccounting() {
        Object.keys(addressCopyMap).forEach(function (target) {
            var source = form.querySelector('[name="' + addressCopyMap[target] + '"]');
            var destination = form.querySelector('[name="' + target + '"]');
            if (source && destination) {
                destination.value = source.value;
            }
        });

        if (copyAccountAddressStatus) {
            copyAccountAddressStatus.textContent = 'Address copied from Address.';
        }
    }

    function copyCompanyToAccounting() {
        if (!accountingSame || !accountingSame.checked) {
            return;
        }

        Object.keys(copyMap).forEach(function (target) {
            var source = form.querySelector('[name="' + copyMap[target] + '"]');
            var destination = form.querySelector('[name="' + target + '"]');
            if (source && destination) {
                destination.value = source.value;
            }
        });
    }

    function updateAuctionGate() {
        if (!auctionInput || !saveButton) {
            return;
        }

        var ready = auctionInput.value.trim() !== '';
        saveButton.disabled = !ready;
        saveButton.setAttribute('aria-disabled', ready ? 'false' : 'true');
    }

    function showLogoPreview() {
        if (!logoInput || !logoPreview) {
            return;
        }

        var file = logoInput.files && logoInput.files[0];
        if (objectUrl !== null) {
            URL.revokeObjectURL(objectUrl);
            objectUrl = null;
        }

        if (!file) {
            logoPreview.innerHTML = '<span>LOGO</span>';
            return;
        }

        objectUrl = URL.createObjectURL(file);
        logoPreview.innerHTML = '';
        var image = document.createElement('img');
        image.alt = 'Selected company logo';
        image.src = objectUrl;
        logoPreview.appendChild(image);
    }

    if (customerType) {
        customerType.addEventListener('change', updateCustomerType);
    }
    if (otherProduct) {
        otherProduct.addEventListener('change', toggleOtherProduct);
    }
    productCategoryInputs.forEach(function (checkbox) {
        checkbox.addEventListener('change', syncProductBrandFields);
    });
    if (accountingSame) {
        accountingSame.addEventListener('change', copyCompanyToAccounting);
    }
    if (copyAccountAddress) {
        copyAccountAddress.addEventListener('click', copyAddressToAccounting);
    }
    var productBrandLogoData = document.getElementById('product-brand-logo-data');
    var productBrandLogos = {};

    if (productBrandLogoData) {
        try {
            var parsedBrandLogos = JSON.parse(productBrandLogoData.getAttribute('data-brands') || '[]');
            if (Array.isArray(parsedBrandLogos)) {
                parsedBrandLogos.forEach(function (brand) {
                    if (brand && brand.key && brand.url) {
                        productBrandLogos[brand.key] = brand;
                    }
                });
            }
        } catch (error) {
            productBrandLogos = {};
        }
    }

    function normalizeBrand(value) {
        return String(value || '')
            .toUpperCase()
            .replace(/&/g, ' AND ')
            .replace(/[^A-Z0-9]+/g, ' ')
            .trim()
            .replace(/\s+/g, ' ');
    }

    function findProductBrandLogo(value) {
        var normalized = normalizeBrand(value);
        if (normalized === '') {
            return null;
        }
        if (productBrandLogos[normalized]) {
            return productBrandLogos[normalized];
        }

        var best = null;
        var bestLength = 0;
        Object.keys(productBrandLogos).forEach(function (key) {
            if (normalized.indexOf(key + ' ') === 0 && key.length > bestLength) {
                best = productBrandLogos[key];
                bestLength = key.length;
            }
        });
        return best;
    }

    function updateProductBrandLogo(input) {
        var field = input.closest('.reg-brand-field');
        if (!field) {
            return;
        }
        var holder = field.querySelector('[data-brand-logo-for]');
        if (!holder) {
            return;
        }

        holder.innerHTML = '';
        var brand = findProductBrandLogo(input.value);
        if (!brand) {
            holder.hidden = true;
            return;
        }

        var image = document.createElement('img');
        image.src = brand.url;
        image.alt = brand.name;
        image.title = brand.name;
        image.loading = 'lazy';
        holder.appendChild(image);
        holder.hidden = false;
    }

    var productBrandInputs = form.querySelectorAll('input[name^="product_brands"]');
    productBrandInputs.forEach(function (input) {
        input.addEventListener('input', function () {
            updateProductBrandLogo(input);
        });
        input.addEventListener('change', function () {
            updateProductBrandLogo(input);
        });
        updateProductBrandLogo(input);
    });

    if (addressSearch) {
        addressSearch.addEventListener('input', function () {
            window.clearTimeout(addressSearchTimer);
            addressSearchTimer = window.setTimeout(searchAddress, 180);
        });

        addressSearch.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                if (addressSearchResults && !addressSearchResults.hidden
                    && addressSearchActive >= 0 && addressSearchItems[addressSearchActive]) {
                    chooseAddress(addressSearchItems[addressSearchActive]);
                }
                return;
            }

            if (!addressSearchResults || addressSearchResults.hidden) {
                return;
            }

            var count = addressSearchItems.length;
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                setAddressActive(count > 0 ? (addressSearchActive + 1) % count : -1);
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                setAddressActive(count > 0 ? (addressSearchActive <= 0 ? count - 1 : addressSearchActive - 1) : -1);
            } else if (event.key === 'Escape') {
                closeAddressResults();
            }
        });

        document.addEventListener('click', function (event) {
            var container = addressSearch.closest('.address-search');
            if (container && !container.contains(event.target)) {
                closeAddressResults();
            }
        });
    }
    if (logoInput) {
        logoInput.addEventListener('change', showLogoPreview);
    }
    if (auctionInput) {
        auctionInput.addEventListener('input', updateAuctionGate);
    }

    updateCustomerType();
    toggleOtherProduct();
    syncProductBrandFields();
    updateAuctionGate();
    showLogoPreview();
})();
