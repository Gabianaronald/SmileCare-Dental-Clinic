#!/bin/sh
set -eu

cd /var/www/html

mkdir -p storage/app/data
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache

php -r '
$dir = "storage/app/data";
$users = "$dir/users.json";
$appointments = "$dir/appointments.json";

if (!file_exists($users)) {
    $name = getenv("ADMIN_NAME") ?: "";
    $email = strtolower(trim(getenv("ADMIN_EMAIL") ?: ""));
    $password = getenv("ADMIN_PASSWORD") ?: "";

    if ($name === "" || $email === "" || $password === "") {
        fwrite(STDERR, "Missing ADMIN_NAME, ADMIN_EMAIL, or ADMIN_PASSWORD environment variables.\n");
        exit(1);
    }

    $data = [[
        "id" => 1,
        "name" => $name,
        "email" => $email,
        "password" => password_hash($password, PASSWORD_BCRYPT, ["cost" => 12]),
        "role" => "admin"
    ]];

    file_put_contents($users, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL, LOCK_EX);
}

if (!file_exists($appointments)) {
    file_put_contents($appointments, "[]\n", LOCK_EX);
}
'

chown -R www-data:www-data storage/app/data
exec apache2-foreground