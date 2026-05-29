import os

# Define the HTML snippet to insert for the Bank Dropdown
bank_html = """
                                        <div class="col-md-6" id="bank_select_container" style="display: none;">
                                            <label for="bank_select" class="form-label">Select Bank <span class="text-danger">*</span></label>
                                            <select class="form-select" id="bank_select" name="bank_id">
                                                <option value="" selected disabled>Select Bank</option>
                                                @if(isset($banks) && is_array($banks))
                                                    @foreach($banks as $bank)
                                                        <option value="{{ $bank['id'] }}" data-name="{{ $bank['bank_name'] }}" {{ old('bank_id') == $bank['id'] ? 'selected' : '' }}>
                                                            {{ $bank['bank_name'] }} ({{ $bank['account_no'] }})
                                                        </option>
                                                    @endforeach
                                                @endif
                                            </select>
                                            <input type="hidden" name="bank_name" id="bank_name_input" value="{{ old('bank_name') }}">
                                            <div class="invalid-feedback">Please select a bank.</div>
                                        </div>"""

# Define the JS snippet to append at the end of the script tag
bank_js = """
        // Bank Selection Logic
        window.toggleBankSelect = function() {
            var methodSelect = document.getElementById('payment_method');
            if (!methodSelect) {
                // For Visa and others that might have multiple payment methods or different names
                methodSelect = document.getElementById('payment_mode');
            }
            const method = methodSelect ? methodSelect.value : null;
            const bankContainer = document.getElementById('bank_select_container');
            const bankSelect = document.getElementById('bank_select');
            
            if (bankContainer && bankSelect) {
                if (method === 'online') {
                    bankContainer.style.display = 'block';
                    bankSelect.setAttribute('required', 'required');
                } else {
                    bankContainer.style.display = 'none';
                    bankSelect.removeAttribute('required');
                    bankSelect.value = '';
                    const nameInput = document.getElementById('bank_name_input');
                    if(nameInput) nameInput.value = '';
                }
            }
        };

        // Capture bank name on change
        const bs = document.getElementById('bank_select');
        if (bs) {
            bs.addEventListener('change', function() {
                const selectedOption = this.options[this.selectedIndex];
                const nameInput = document.getElementById('bank_name_input');
                if (selectedOption && nameInput) {
                    nameInput.value = selectedOption.getAttribute('data-name') || '';
                }
            });
        }
        
        // Initial setup
        toggleBankSelect();
"""

files = [
    'resources/views/hotels/create.blade.php',
    'resources/views/holiday-packages/create.blade.php',
    'resources/views/transportations/create.blade.php',
    'resources/views/vfs-appointments/create.blade.php',
    'resources/views/other-services/create.blade.php'
    # Visa Applications will be handled separately due to multiple arrays
]

def update_file(filepath):
    print(f"Working on {filepath}...")
    with open(filepath, 'r') as f:
        content = f.read()

    # Step 1: Add onchange="toggleBankSelect()" to the payment method/mode selects
    content = content.replace('name="payment_method" required>', 'name="payment_method" required onchange="toggleBankSelect()">')
    content = content.replace('name="payment_mode" required>', 'name="payment_mode" required onchange="toggleBankSelect()">')
    content = content.replace('id="payment_method" name="payment_method"', 'id="payment_method" name="payment_method" onchange="toggleBankSelect()"')
    content = content.replace('id="payment_mode" name="payment_mode"', 'id="payment_mode" name="payment_mode" onchange="toggleBankSelect()"')

    # Ensure it's not duplicated
    content = content.replace('required onchange="toggleBankSelect()" onchange="toggleBankSelect()">', 'required onchange="toggleBankSelect()">')
    content = content.replace('onchange="toggleBankSelect()" onchange="toggleBankSelect()', 'onchange="toggleBankSelect()"')
    
    # Step 2: Inject the HTML right after the payment method div
    # Look for the closing </div> of the payment method block.
    # A simple targeted way is to find the </select> of payment method, then find the next </div>
    payment_tag = '<select class="form-select" id="payment_method"'
    if payment_tag not in content:
        payment_tag = '<select class="form-select" id="payment_mode"'
    
    if payment_tag in content:
        split_point = content.find(payment_tag)
        # Find the next closing select
        end_select = content.find('</select>', split_point)
        # Find the next closing div after that
        end_div = content.find('</div>', end_select) + 6
        
        # Inject HTML
        if 'id="bank_select_container"' not in content:
            content = content[:end_div] + bank_html + content[end_div:]

    # Step 3: Inject JS
    if 'toggleBankSelect =' not in content:
        # Before the closing </script> tag
        js_insert = content.rfind('});\n</script>')
        if js_insert == -1:
            js_insert = content.rfind('</script>')
            if js_insert != -1:
                content = content[:js_insert] + bank_js + "\n" + content[js_insert:]
        else:
            content = content[:js_insert] + bank_js + "\n" + content[js_insert:]


    # Special case, some scripts might have different setup
    # Make sure to append toggleBankSelect call to wallet logic if exists
    content = content.replace('walletHint.style.display = \'none\';\n            }\n        }', 'walletHint.style.display = \'none\';\n            }\n            if(typeof toggleBankSelect === "function") toggleBankSelect();\n        }')
    
    with open(filepath, 'w') as f:
        f.write(content)
    print(f"Updated {filepath}")

for f in files:
    update_file(f)
