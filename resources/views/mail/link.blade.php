<!doctype html>
<html lang="{{ $lang }}">

<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title>{{ $heading }}</title>
</head>

<body style="margin:0;padding:24px 16px;background:#17191b;font-family:'Arial Narrow',Arial,sans-serif;color:#ffffff">
	<div style="max-width:480px;margin:0 auto;padding:28px 24px;background:#24272a;border-radius:14px">
		<h1 style="margin:0 0 16px;font-size:30px;line-height:1.1;color:#ffffff">{{ $heading }}</h1>
		<p style="margin:0 0 24px;font-size:17px;line-height:1.5;color:#c6cbd0">{{ $body }}</p>
		<a href="{{ $url }}" style="display:block;padding:16px;border-radius:14px;background:#d8262c;color:#ffffff;font-size:19px;font-weight:bold;text-align:center;text-decoration:none">{{ $button }}</a>
		<p style="margin:24px 0 4px;font-size:14px;color:#b0b6bb">{{ $fallback }}</p>
		<a href="{{ $url }}" style="font-size:14px;color:#8fb6ff;word-break:break-all">{{ $url }}</a>
	</div>
</body>

</html>
