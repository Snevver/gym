<!doctype html>
<html lang="en">

<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
	<meta name="description" content="gym">
	<meta name="theme-color" content="#17191b">
	<meta name="mobile-web-app-capable" content="yes">
	<meta name="apple-mobile-web-app-capable" content="yes">
	<meta name="apple-mobile-web-app-status-bar-style" content="black">
	<meta name="apple-mobile-web-app-title" content="Gym">
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=Saira+Condensed:wght@400;600;700;800&display=swap" rel="stylesheet">
	<link rel="icon" type="image/webp" href="/images/logo.webp">
	<link rel="apple-touch-icon" href="/images/logo.webp">
	<meta name="csrf-token" content="{{ csrf_token() }}">
	@vite(['resources/js/app.js', 'resources/css/app.css'])
	<title>{{ $title ?? 'Home' }}</title>
</head>

<body>
	<div id="app" data-page="{{ $page }}" data-auth="{{ Auth::check() ? 'true' : 'false' }}" data-user="{{ json_encode(Auth::check() ? ['email' => Auth::user()->email, 'canInvite' => Auth::user()->can('invite')] : null) }}" data-props="{{ json_encode($props ?? []) }}"></div>
</body>

</html>