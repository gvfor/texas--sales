import os

# Script to update show.blade.php files to display bank details in the invoice section.

show_files = [
    'resources/views/flights/show.blade.php',
    'resources/views/hotels/show.blade.php',
    'resources/views/holiday-packages/show.blade.php',
    'resources/views/transportations/show.blade.php',
    'resources/views/vfs-appointments/show.blade.php',
    'resources/views/other-services/show.blade.php'
]

bank_html = """                                        <tr>
                                            <th>Bank Name</th>
                                            <td>{{ ${resource_var}->bank_name ?? 'N/A' }}</td>
                                        </tr>"""

# Map files to their specific resource variable
# E.g. flights -> $booking, hotels -> $booking, other-services -> $service
# For VFS Appointments, the controller might pass $appointment
resource_vars = {
    'flights': 'booking',
    'hotels': 'booking',
    'holiday-packages': 'package',
    'transportations': 'transportation',
    'vfs-appointments': 'appointment',
    'other-services': 'service'
}

def update_show_file(filepath):
    print(f"Working on {filepath}...")
    
    # Identify the key for the resource_vars dict
    key = None
    for k in resource_vars.keys():
        if k in filepath:
            key = k
            break
            
    if not key:
        print(f"Skipping {filepath}, unknown resource.")
        return
        
    var_name = resource_vars[key]
    
    with open(filepath, 'r') as f:
        content = f.read()

    # Look for the Payment Method row in the invoice table
    search_str = f"""                                        <tr>
                                            <th>Payment Method</th>
                                            <td class="text-uppercase">{{ ${var_name}->payment_method ?? 'N/A' }}</td>
                                        </tr>"""
                                        
    search_str_alt1 = f"""                                        <tr>
                                            <th>Payment Method</th>
                                            <td class="text-uppercase">{{ ${var_name}->payment_mode ?? 'N/A' }}</td>
                                        </tr>"""
                                        
    search_str_alt2 = f"""                                        <tr>
                                            <th>Payment Mode</th>
                                            <td class="text-uppercase">{{ ${var_name}->payment_mode ?? 'N/A' }}</td>
                                        </tr>"""
                                        
    target = None
    if search_str in content:
        target = search_str
    elif search_str_alt1 in content:
        target = search_str_alt1
    elif search_str_alt2 in content:
        target = search_str_alt2
        
    if target and '<th>Bank Name</th>' not in content:
        # We need to conditionally display it
        # Wait, the easiest way is to add an @if statement
        
        # Determine the field name inside the condition based on the target found
        condition_field = 'payment_method' if 'payment_method' in target else 'payment_mode'
        
        replacement = target + f"""
                                        @if(strtolower(${var_name}->{condition_field}) === 'online')
                                        <tr>
                                            <th>Bank Name</th>
                                            <td class="text-uppercase">{{ ${var_name}->bank_name ?? 'N/A' }}</td>
                                        </tr>
                                        @endif
                                        """
        content = content.replace(target, replacement)
        
        with open(filepath, 'w') as f:
            f.write(content)
        print(f"Updated {filepath}")
    else:
        print(f"Target string not found or already updated in {filepath}")

for f in show_files:
    if os.path.exists(f):
        update_show_file(f)
    else:
        print(f"File not found: {f}")
