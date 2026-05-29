import os

models_to_update = [
    'app/Models/FlightBooking.php',
    'app/Models/HotelBooking.php',
    'app/Models/HolidayPackage.php',
    'app/Models/Transportation.php',
    'app/Models/VfsAppointment.php',
    'app/Models/OtherService.php',
    'app/Models/SalesVisaApplication.php',
    'app/Models/SalesVisaApplicant.php',
]

for filepath in models_to_update:
    if os.path.exists(filepath):
        with open(filepath, 'r') as f:
            content = f.read()
            
        if 'protected $fillable' in content and 'bank_id' not in content:
            # We want to add 'bank_id',\n        'bank_name', inside the $fillable array
            # Let's find the end of the $fillable array or just before the closing ];
            
            # Simple approach: find 'payment_method', or 'payment_mode', or 'processing_status',
            # and insert after it, or just find the closing bracket of $fillable.
            
            # Let's find the closing bracket of $fillable
            fillable_start = content.find('protected $fillable = [')
            if fillable_start != -1:
                fillable_end = content.find('];', fillable_start)
                
                # Insert right before the last closing bracket inside fillable
                insertion = "        'bank_id',\n        'bank_name',\n    "
                new_content = content[:fillable_end] + insertion + content[fillable_end:]
                
                with open(filepath, 'w') as f:
                    f.write(new_content)
                print(f"Updated {filepath}")
            else:
                print(f"Could not find $fillable in {filepath}")
    else:
        print(f"File not found: {filepath}")
