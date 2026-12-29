@unless ($omitStatement ?? false)
    <p class="company-statement">Soo Hungry is a food and restaurant brand operated by Soo Hungry Inc., a company registered in Canada.</p>
@endunless
<address class="company-address">
    <strong>Soo Hungry Inc.</strong>
    <span>2482 Yonge Street #1433</span>
    <span>Toronto, Ontario M4P 2H5</span>
    <a href="{{ \App\Support\PublicUrl::to() }}">www.soohungry.com</a>
</address>
