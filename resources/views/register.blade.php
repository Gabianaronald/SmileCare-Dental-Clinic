
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Registration</title>
    <link rel="stylesheet" href="{{ asset('css/register.css') }}">
</head>
<body>
<div class="login-container">
    <h1>Create Patient Account</h1>

    @if ($errors->any())
        <p style="color:red">
            {{ $errors->first() }}
        </p>
    @endif

    <form action="{{ route('register.submit') }}" method="POST">
        @csrf


        <input type="text" name="name" placeholder="Enter fullname" required>
        <br><br>
        <input type="email" name="email" placeholder="Enter email" required>
        <br><br>
        <input type="password" name="password" placeholder="Enter password" required>
        <br><br>
        <input type="password" name="password_confirmation" placeholder="Re-type password" required>
        <br><br>
        <button type="submit">Sign Up</button>

    </form>

    <p>Already have an account?</p>

<a href="{{ route('login') }}">Login</a>
</div>
</body>
</html>
