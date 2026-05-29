import os
import glob

files = glob.glob('d:\\texas_sales_portal\\resources\\views\\**\\create.blade.php', recursive=True)

for filepath in files:
    with open(filepath, 'r', encoding='utf-8') as f:
        content = f.read()
    
    # Check if the exact bad string is in the content
    bad_str = "{{ $bank['bank_name'] }} ({{ $bank['account_no'] }})"
    if bad_str in content:
        # replace it with a ternary that checks for account_no
        good_str = "{{ $bank['bank_name'] }} {{ isset($bank['account_no']) && $bank['account_no'] ? '(' . $bank['account_no'] . ')' : '' }}"
        content = content.replace(bad_str, good_str)
        with open(filepath, 'w', encoding='utf-8') as f:
            f.write(content)
        print(f"Updated {filepath}")
