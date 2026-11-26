<?php
$now = date('Y-m-d H:i:s');
$rows = [];

foreach ([46, 45] as $sid) {
    $count = 0;
    $cursor = new DateTime('yesterday');
    while ($count < 90) {
        if ((int)$cursor->format('w') !== 0) { // skip Sunday
            $date = $cursor->format('Y-m-d');
            $rows[] = "  ($sid, '$date', '$date 08:00:00', 15.9753, 120.5707, 'Company Office, Lingayen, Pangasinan', 'verified', '$date 12:00:00', 15.9753, 120.5707, 'Company Office, Lingayen, Pangasinan', 'verified', '$date 13:00:00', 15.9753, 120.5707, 'Company Office, Lingayen, Pangasinan', 'verified', '$date 17:00:00', 15.9753, 120.5707, 'Company Office, Lingayen, Pangasinan', 'verified', 8.00, 'verified', '$now', '$now')";
            $count++;
        }
        $cursor->modify('-1 day');
    }
}

$sql  = "-- DTR: Kathleen De Vera (ID 46) and Eunice Garcia (ID 45)\n";
$sql .= "-- 90 working days Mon-Sat x 8 hrs = 720 hrs each, all 4 slots verified\n\n";
$sql .= "DELETE FROM daily_time_records WHERE student_id IN (45, 46);\n\n";
$sql .= "INSERT INTO daily_time_records\n";
$sql .= "  (student_id, record_date,\n";
$sql .= "   time_in, time_in_latitude, time_in_longitude, time_in_address, am_time_in_status,\n";
$sql .= "   time_out, time_out_latitude, time_out_longitude, time_out_address, am_time_out_status,\n";
$sql .= "   pm_time_in, pm_time_in_latitude, pm_time_in_longitude, pm_time_in_address, pm_time_in_status,\n";
$sql .= "   pm_time_out, pm_time_out_latitude, pm_time_out_longitude, pm_time_out_address, pm_time_out_status,\n";
$sql .= "   hours_worked, status, created_at, updated_at)\n";
$sql .= "VALUES\n";
$sql .= implode(",\n", $rows) . ";\n";

file_put_contents('C:/xampp/htdocs/ojt_system/dtr_insert.sql', $sql);
echo "Done! " . count($rows) . " rows written to dtr_insert.sql\n";

