
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Login</title>
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
</head>
<body>
<nav class="navbar">
    <div class="logo">
        DENTAL CLINIC
    </div>

    <ul class="nav-links">
        <li class="home"><a href="{{ route('home') }}">Home</a></li>
        <li class="service"><a href="{{ route('home') }}#services">Services</a></li>
        <li class="about"><a href="{{ route('home') }}#about">About Us</a></li>
        <li class="contact"><a href="{{ route('home') }}#contact">Contact</a></li>
        <li><a href="{{ route('login') }}" class="book-btn">Book Appointment</a></li>
    </ul>
</nav>

<div class="login-container">
    <div class="login-card">   
    <h1>Welcome</h1>

    @if ($errors->any())
        <p style="color:red">
            {{ $errors->first() }}
        </p>
    @endif
    <div class="input-group">
    <form action="{{ route('login.submit') }}" method="POST">
        @csrf

  
        <input type="email" name="email" placeholder="Enter email" required>

        <br><br>

        <input type="password" name="password" placeholder="Enter password" required>

        <br><br>

        <button class="loginBtn" type="submit">Login</button>
    </form>

    <p>Don't have an account?</p>

    <a href="{{ route('register') }}">Create Account</a>
    </div>
    </div>
</div>
</body>
</html>
