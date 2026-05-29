<?php
$tables = ['flight_bookings','hotel_bookings','transportations','vfs_appointments','holiday_packages','other_services','sales_visa_applicants','flight_passengers'];
foreach ($tables as $t) {
    if (Schema::hasTable($t)) {
        echo "$t: " . implode(',', Schema::getColumnListing($t)) . "\n";
    } else {
        echo "$t: NOT FOUND\n";
    }
}
