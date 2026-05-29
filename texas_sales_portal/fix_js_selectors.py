import os

target_files = [
    'resources/views/hotels/create.blade.php',
    'resources/views/holiday-packages/create.blade.php',
    'resources/views/transportations/create.blade.php',
    'resources/views/vfs-appointments/create.blade.php',
    'resources/views/other-services/create.blade.php'
]

# The flight one is working, but let's check its JS too just in case. It uses: 
# const method = document.getElementById('payment_method')?.value;
flight_file = 'resources/views/flights/create.blade.php'

bad_js = """        // Bank Selection Logic
        window.toggleBankSelect = function() {
            var methodSelect = document.getElementById('payment_method');
            if (!methodSelect) {
                // For Visa and others that might have multiple payment methods or different names
                methodSelect = document.getElementById('payment_mode');
            }
            const method = methodSelect ? methodSelect.value : null;"""

good_js = """        // Bank Selection Logic
        window.toggleBankSelect = function() {
            var methodSelect = document.querySelector('[name="payment_method"]') || document.querySelector('[name="payment_mode"]');
            const method = methodSelect ? methodSelect.value : null;"""

for filepath in target_files:
    full_path = os.path.join('d:\\texas_sales_portal', filepath)
    if os.path.exists(full_path):
        with open(full_path, 'r', encoding='utf-8') as f:
            content = f.read()
            
        if bad_js in content:
            content = content.replace(bad_js, good_js)
            with open(full_path, 'w', encoding='utf-8') as f:
                f.write(content)
            print(f"Updated {full_path}")
        else:
            print(f"bad_js not found in {full_path}")

# Fix flights too
with open(os.path.join('d:\\texas_sales_portal', flight_file), 'r', encoding='utf-8') as f:
    content = f.read()
    
flight_bad_js = """        // Bank Selection Logic
        window.toggleBankSelect = function() {
            const method = document.getElementById('payment_method')?.value;"""

flight_good_js = """        // Bank Selection Logic
        window.toggleBankSelect = function() {
            var methodSelect = document.querySelector('[name="payment_method"]') || document.querySelector('[name="payment_mode"]');
            const method = methodSelect ? methodSelect.value : null;"""

if flight_bad_js in content:
    content = content.replace(flight_bad_js, flight_good_js)
    with open(os.path.join('d:\\texas_sales_portal', flight_file), 'w', encoding='utf-8') as f:
        f.write(content)
    print(f"Updated flights")
