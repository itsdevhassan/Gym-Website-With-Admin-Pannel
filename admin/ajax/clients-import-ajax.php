<?php

require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json; charset=utf-8');

/*
|--------------------------------------------------------------------------
| Helper: JSON Response
|--------------------------------------------------------------------------
*/
function import_response(bool $success, string $message, array $extra = []): void
{
    echo json_encode(
        array_merge(
            [
                'success' => $success,
                'message' => $message
            ],
            $extra
        ),
        JSON_UNESCAPED_UNICODE
    );

    exit;
}


/*
|--------------------------------------------------------------------------
| CSRF Verification
|--------------------------------------------------------------------------
*/
if (!csrf_verify($_POST['csrf_token'] ?? '')) {
    import_response(
        false,
        'Invalid session. Please refresh the page and try again.'
    );
}


/*
|--------------------------------------------------------------------------
| Read Excel Rows
|--------------------------------------------------------------------------
*/
$rowsJson = $_POST['rows'] ?? '[]';

$rows = json_decode($rowsJson, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    import_response(
        false,
        'Invalid Excel data received. Please try uploading the file again.'
    );
}

if (!is_array($rows) || empty($rows)) {
    import_response(
        false,
        'No rows found in the Excel file.'
    );
}


/*
|--------------------------------------------------------------------------
| Normalize Excel Column Names
|--------------------------------------------------------------------------
|
| Examples:
|
| "Full Name"       -> full_name
| "Phone Number"    -> phone_number
| "Fee Amount"      -> fee_amount
| "Paid Amount"     -> paid_amount
| "E-mail Address"  -> email_address
|
|--------------------------------------------------------------------------
*/
function normalize_column_name(string $key): string
{
    $key = trim($key);

    // Convert to lowercase
    $key = strtolower($key);

    // Replace special characters/spaces with underscore
    $key = preg_replace('/[^a-z0-9]+/', '_', $key);

    // Remove underscores from beginning/end
    return trim($key, '_');
}


/*
|--------------------------------------------------------------------------
| Get Value From Multiple Possible Column Names
|--------------------------------------------------------------------------
*/
function get_excel_value(array $row, array $possibleKeys, $default = '')
{
    foreach ($possibleKeys as $key) {

        $key = normalize_column_name($key);

        if (array_key_exists($key, $row)) {
            return $row[$key];
        }
    }

    return $default;
}


/*
|--------------------------------------------------------------------------
| Clean Excel Value
|--------------------------------------------------------------------------
*/
function clean_import_value($value): string
{
    if ($value === null) {
        return '';
    }

    if (is_array($value)) {
        return '';
    }

    return trim((string) $value);
}


/*
|--------------------------------------------------------------------------
| Prepare All Rows
|--------------------------------------------------------------------------
*/
$normalizedRows = [];

foreach ($rows as $originalRow) {

    if (!is_array($originalRow)) {
        continue;
    }

    $normalizedRow = [];

    foreach ($originalRow as $key => $value) {

        $normalizedKey = normalize_column_name((string) $key);

        if ($normalizedKey === '') {
            continue;
        }

        $normalizedRow[$normalizedKey] = $value;
    }

    // Ignore completely empty rows
    $hasData = false;

    foreach ($normalizedRow as $value) {
        if (trim((string) $value) !== '') {
            $hasData = true;
            break;
        }
    }

    if (!$hasData) {
        continue;
    }

    $normalizedRows[] = $normalizedRow;
}


if (empty($normalizedRows)) {
    import_response(
        false,
        'The Excel file contains no usable data.'
    );
}


/*
|--------------------------------------------------------------------------
| Database Insert Statement
|--------------------------------------------------------------------------
|
| This matches your existing clients table structure.
|
|--------------------------------------------------------------------------
*/
try {

    $stmt = $pdo->prepare(
        "INSERT INTO clients
        (
            client_code,
            name,
            phone,
            email,
            gender,
            age,
            address,
            admission_date,
            fee_amount,
            paid_amount,
            payment_status,
            active_status,
            added_by
        )
        VALUES
        (
            ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
        )"
    );

} catch (PDOException $e) {

    import_response(
        false,
        'Unable to prepare client import. Please check your database structure.'
    );
}


/*
|--------------------------------------------------------------------------
| Import Counters
|--------------------------------------------------------------------------
*/
$imported = 0;
$skipped = 0;

$errors = [];


/*
|--------------------------------------------------------------------------
| Start Transaction
|--------------------------------------------------------------------------
*/
try {

    $pdo->beginTransaction();


    /*
    |--------------------------------------------------------------------------
    | Process Each Excel Row
    |--------------------------------------------------------------------------
    */
    foreach ($normalizedRows as $index => $row) {

        /*
        |--------------------------------------------------------------------------
        | Client Name
        |--------------------------------------------------------------------------
        |
        | Supported:
        | name
        | full_name
        | client_name
        | member_name
        |
        */
        $name = clean_import_value(
            get_excel_value(
                $row,
                [
                    'name',
                    'full_name',
                    'client_name',
                    'member_name'
                ]
            )
        );


        /*
        |--------------------------------------------------------------------------
        | Phone
        |--------------------------------------------------------------------------
        |
        | Supported:
        | phone
        | phone_number
        | mobile
        | mobile_number
        | contact
        | contact_number
        |
        */
        $phone = clean_import_value(
            get_excel_value(
                $row,
                [
                    'phone',
                    'phone_number',
                    'mobile',
                    'mobile_number',
                    'contact',
                    'contact_number'
                ]
            )
        );


        /*
        |--------------------------------------------------------------------------
        | Required Fields
        |--------------------------------------------------------------------------
        */
        if ($name === '' || $phone === '') {

            $skipped++;

            $errors[] = 'Row ' . ($index + 2) .
                ': Name or Phone is missing.';

            continue;
        }


        /*
        |--------------------------------------------------------------------------
        | Email
        |--------------------------------------------------------------------------
        */
        $email = clean_import_value(
            get_excel_value(
                $row,
                [
                    'email',
                    'email_address',
                    'e_mail'
                ]
            )
        );

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {

            // Don't completely reject the client because of an invalid email.
            $email = '';
        }


        /*
        |--------------------------------------------------------------------------
        | Gender
        |--------------------------------------------------------------------------
        */
        $gender = clean_import_value(
            get_excel_value(
                $row,
                [
                    'gender',
                    'sex'
                ],
                'Male'
            )
        );


        /*
        |--------------------------------------------------------------------------
        | Normalize Gender
        |--------------------------------------------------------------------------
        */
        $genderLower = strtolower($gender);

        if (
            in_array(
                $genderLower,
                ['female', 'f', 'woman', 'women'],
                true
            )
        ) {

            $gender = 'Female';

        } elseif (
            in_array(
                $genderLower,
                ['other', 'o'],
                true
            )
        ) {

            $gender = 'Other';

        } else {

            $gender = 'Male';
        }


        /*
        |--------------------------------------------------------------------------
        | Age
        |--------------------------------------------------------------------------
        */
        $ageRaw = clean_import_value(
            get_excel_value(
                $row,
                [
                    'age',
                    'years'
                ],
                0
            )
        );

        $age = is_numeric($ageRaw)
            ? (int) $ageRaw
            : 0;

        if ($age < 0) {
            $age = 0;
        }


        /*
        |--------------------------------------------------------------------------
        | Address
        |--------------------------------------------------------------------------
        */
        $address = clean_import_value(
            get_excel_value(
                $row,
                [
                    'address',
                    'home_address',
                    'residential_address'
                ]
            )
        );


        /*
        |--------------------------------------------------------------------------
        | Fee Amount
        |--------------------------------------------------------------------------
        */
        $feeRaw = clean_import_value(
            get_excel_value(
                $row,
                [
                    'fee_amount',
                    'fee',
                    'membership_fee',
                    'monthly_fee',
                    'plan_fee'
                ],
                0
            )
        );

        // Remove commas and currency text if present
        $feeRaw = str_replace(
            [',', 'PKR', 'Rs.', 'Rs'],
            '',
            $feeRaw
        );

        $feeAmount = is_numeric($feeRaw)
            ? (float) $feeRaw
            : 0;


        /*
        |--------------------------------------------------------------------------
        | Paid Amount
        |--------------------------------------------------------------------------
        */
        $paidRaw = clean_import_value(
            get_excel_value(
                $row,
                [
                    'paid_amount',
                    'paid',
                    'amount_paid',
                    'payment',
                    'paid_fee'
                ],
                0
            )
        );

        $paidRaw = str_replace(
            [',', 'PKR', 'Rs.', 'Rs'],
            '',
            $paidRaw
        );

        $paidAmount = is_numeric($paidRaw)
            ? (float) $paidRaw
            : 0;


        /*
        |--------------------------------------------------------------------------
        | Prevent Negative Amounts
        |--------------------------------------------------------------------------
        */
        if ($feeAmount < 0) {
            $feeAmount = 0;
        }

        if ($paidAmount < 0) {
            $paidAmount = 0;
        }


        /*
        |--------------------------------------------------------------------------
        | Payment Status
        |--------------------------------------------------------------------------
        */
        if ($paidAmount <= 0) {

            $paymentStatus = 'Unpaid';

        } elseif ($feeAmount > 0 && $paidAmount >= $feeAmount) {

            $paymentStatus = 'Paid';

        } else {

            $paymentStatus = 'Partial';
        }


        /*
        |--------------------------------------------------------------------------
        | Generate Client Code
        |--------------------------------------------------------------------------
        */
        $clientCode = next_client_code($pdo);


        /*
        |--------------------------------------------------------------------------
        | Admission Date
        |--------------------------------------------------------------------------
        |
        | Excel date is intentionally not required.
        | Existing system behavior uses today's date.
        |
        |--------------------------------------------------------------------------
        */
        $admissionDate = date('Y-m-d');


        /*
        |--------------------------------------------------------------------------
        | Active Status
        |--------------------------------------------------------------------------
        */
        $activeStatus = 'Active';


        /*
        |--------------------------------------------------------------------------
        | Insert Client
        |--------------------------------------------------------------------------
        */
        try {

            $stmt->execute(
                [
                    $clientCode,
                    $name,
                    $phone,
                    $email !== '' ? $email : null,
                    $gender,
                    $age,
                    $address,
                    $admissionDate,
                    $feeAmount,
                    $paidAmount,
                    $paymentStatus,
                    $activeStatus,
                    $currentUserId
                ]
            );

            $imported++;

        } catch (PDOException $e) {

            $skipped++;

            $errors[] = 'Row ' . ($index + 2) .
                ': ' . $e->getMessage();

            continue;
        }
    }


    /*
    |--------------------------------------------------------------------------
    | Commit Transaction
    |--------------------------------------------------------------------------
    */
    $pdo->commit();


} catch (Throwable $e) {

    /*
    |--------------------------------------------------------------------------
    | Rollback If Something Unexpected Happens
    |--------------------------------------------------------------------------
    */
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    import_response(
        false,
        'Import failed: ' . $e->getMessage()
    );
}


/*
|--------------------------------------------------------------------------
| Activity Log
|--------------------------------------------------------------------------
*/
try {

    log_activity(
        $pdo,
        $currentUserId,
        "Imported $imported client(s) via Excel import"
    );

} catch (Throwable $e) {

    // Don't fail the import just because activity logging failed.
}


/*
|--------------------------------------------------------------------------
| Final Response
|--------------------------------------------------------------------------
*/
$message = "$imported client(s) imported successfully.";

if ($skipped > 0) {

    $message .= " $skipped row(s) skipped.";

}


/*
|--------------------------------------------------------------------------
| Return JSON
|--------------------------------------------------------------------------
*/
import_response(
    true,
    $message,
    [
        'imported' => $imported,
        'skipped' => $skipped,
        'total_rows' => count($normalizedRows),
        'errors' => $errors
    ]
);