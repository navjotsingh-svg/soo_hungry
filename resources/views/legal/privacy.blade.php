@extends('legal.page')
@section('heading', 'Privacy Policy')
@section('lede', 'What Soo Hungry keeps when a customer writes a location on WhatsApp, and who is allowed to see it.')
@section('legal')
    <p>Soo Hungry takes WhatsApp orders for a café and a tiffin kitchen. This page says what is stored and who can see it. The public address of this policy is <a href="{{ \App\Support\PublicUrl::to('privacy') }}">{{ \App\Support\PublicUrl::to('privacy') }}</a>.</p>
    <h2>What is stored</h2>
    <p>A customer’s phone number, name, and the messages they send. A pickup order stores the items, the pickup time, and whether it was paid. A tiffin customer can also have a delivery address, diet, meal days, portion counts, and an unpaid balance. Staff accounts store a name, an email, a role, and a password.</p>
    <h2>Why</h2>
    <p>The location uses this to confirm an order, print a café ticket, pack the right tiffin, and follow up on an unpaid bill. Messages are kept so staff can see the conversation that created the order.</p>
    <h2>Who can see it</h2>
    <p>Staff of that location can see that location’s customers. Another location cannot. WhatsApp, through Meta, carries the messages. A café ticket can be sent to that location’s Clover printer. Soo Hungry does not sell customer lists.</p>
    <h2>How long</h2>
    <p>A customer record stays while that person orders from the location. A bill can stay while it is unpaid, and for as long as the location must keep it. After a deletion request, the location removes the rest.</p>
    <h2>Your choice</h2>
    <p>You can ask the location to correct your name or address, or to delete your record. The steps are on the <a href="{{ route('data-deletion') }}">Data Deletion</a> page.</p>
@endsection
