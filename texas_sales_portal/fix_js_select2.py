import os

target_files = [
    'resources/views/flights/create.blade.php',
    'resources/views/hotels/create.blade.php',
    'resources/views/holiday-packages/create.blade.php',
    'resources/views/transportations/create.blade.php',
    'resources/views/vfs-appointments/create.blade.php',
    'resources/views/other-services/create.blade.php'
]

bad_js_1 = """        // Capture bank name on change
        document.getElementById('bank_select')?.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            if (selectedOption) {
                document.getElementById('bank_name_input').value = selectedOption.getAttribute('data-name') || '';
            }
        });"""

bad_js_2 = """        // Capture bank name on change
        const bs = document.getElementById('bank_select');
        if (bs) {
            bs.addEventListener('change', function() {
                const selectedOption = this.options[this.selectedIndex];
                const nameInput = document.getElementById('bank_name_input');
                if (selectedOption && nameInput) {
                    nameInput.value = selectedOption.getAttribute('data-name') || '';
                }
            });
        }"""

good_js = """        // Capture bank name on change correctly with Select2 support
        $('#bank_select').on('change', function() {
            const selectedOption = $(this).find('option:selected');
            const dataName = selectedOption.attr('data-name');
            if (dataName !== undefined) {
                $('#bank_name_input').val(dataName);
            } else {
                $('#bank_name_input').val('');
            }
        });"""

for filepath in target_files:
    full_path = os.path.join('d:\\texas_sales_portal', filepath)
    if os.path.exists(full_path):
        with open(full_path, 'r', encoding='utf-8') as f:
            content = f.read()
            
        updated = False
        if bad_js_1 in content:
            content = content.replace(bad_js_1, good_js)
            updated = True
        elif bad_js_2 in content:
            content = content.replace(bad_js_2, good_js)
            updated = True
            
        if updated:
            with open(full_path, 'w', encoding='utf-8') as f:
                f.write(content)
            print(f"Updated JS in {full_path}")
        else:
            print(f"bad_js not found in {full_path}")
