@extends('legal.page')
@section('heading', 'Data Deletion')
@section('lede', 'Ask the location to remove your record. This page is also the data deletion instructions for the Soo Hungry Meta app.')
@section('legal')
    <p>You can ask a location to delete the record Soo Hungry keeps about you. This is also the data deletion instructions page for the Soo Hungry Meta app. The public address of these instructions is <a href="{{ \App\Support\PublicUrl::to('data-deletion') }}">{{ \App\Support\PublicUrl::to('data-deletion') }}</a>.</p>
    <h2>How to ask</h2>
    <p>Send the location a WhatsApp message from the same number you use for orders: “Please delete my data.” You can also ask a staff member at that location and give them that phone number.</p>
    <h2>What is deleted</h2>
    <p>The location removes your customer record from Soo Hungry. That includes your name, phone number, delivery address, WhatsApp conversation in the inbox, pickup orders, and tiffin schedule.</p>
    <h2>What can stay for a while</h2>
    <p>An unpaid bill, or a payment record the location must keep, can stay until that duty ends. It is then removed. The chat in the WhatsApp app on your phone is kept by WhatsApp until you delete it there.</p>
    <h2>Staff accounts</h2>
    <p>A staff login is removed by the owner of that location. Ask the owner, and include the email on the account.</p>
@endsection
