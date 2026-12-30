<?php
// account IDs shown on the site: a prefix, then the row's number as 3 hex digits
// e.g. customer 6 -> CST-006, 100 -> CST-064, 4095 -> CST-FFF (after that 4 digits, CST-1000; never cut off)

function idCode($prefix, $number) {
    return sprintf('%s-%03X', $prefix, $number);
}

// the same as SQL; $column is always a column name written in the code, never user input
function idCodeSql($prefix, $column) {
    return "CONCAT('$prefix-', LPAD(HEX($column), GREATEST(3, LENGTH(HEX($column))), '0'))";
}

// the ID of any account; the query must have Users u, Staffs s, Doctors d and Customers c
function accountCodeSql() {
    return "COALESCE(s.staff_code, " . idCodeSql('DOC', 'd.doctor_id') . ", " . idCodeSql('CST', 'c.customer_id') . ",
        IF(u.user_role = 'Admin', " . idCodeSql('ADM', 'u.user_id') . ", " . idCodeSql('USR', 'u.user_id') . "))";
}
