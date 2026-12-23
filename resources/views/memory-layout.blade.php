@switch($memory['id'])
@case(1)
<div class="delivery-stage"><div class="office-window" aria-hidden="true"><i></i><i></i><i></i></div><div class="desk-portrait">@include('scene',['scene'=>1,'caption'=>$memory['title']])</div><div class="dispatch-note">@include('memory-prose')@include('interaction',['id'=>1])<div data-reading-end></div></div><div class="desk-stamp" aria-hidden="true">✦</div></div>
@break
@case(2)
<div class="timeline-stage"><div class="timeline-heading">@include('memory-prose')</div><div class="planning-wall"><div class="gantt-decoration" aria-hidden="true">@for($i=0;$i<4;$i++)<i style="--row:{{ $i }}"></i>@endfor</div>@include('scene',['scene'=>2,'caption'=>$memory['title']])</div><div class="timeline-axis" aria-hidden="true"><i></i><i></i><i></i><i></i></div><div data-reading-end></div></div>
@break
@case(3)
<div class="rivalry-stage"><div class="rivalry-symbol left-symbol" aria-hidden="true">&lt;?&gt;</div><div class="rivalry-symbol right-symbol" aria-hidden="true">{ }</div><div class="debate-portrait">@include('scene',['scene'=>3,'caption'=>$memory['title']])</div><div class="debate-transcript">@include('memory-prose')@include('interaction',['id'=>3])<div data-reading-end></div></div></div>
@break
@case(4)
<div class="notebook-stage"><div class="notebook-visual">@include('scene',['scene'=>4,'caption'=>$memory['title']])<span class="handnote">{{ $story['copy']['text_026'] }}</span></div><div class="notebook-paper"><div class="notebook-binding" aria-hidden="true"></div>@include('memory-prose')@include('interaction',['id'=>4])<div data-reading-end></div></div></div>
@break
@case(5)
<div class="constellation-stage"><div class="orbit-portrait">@include('scene',['scene'=>5,'caption'=>$memory['title']])</div><div class="idea-orbits" aria-hidden="true"><i>✧</i><i>?</i><i>✦</i></div><div class="focus-column">@include('memory-prose')@include('interaction',['id'=>5])<div data-reading-end></div></div></div>
@break
@case(6)
<div class="receipt-stage"><div class="lunch-still-life">@include('scene',['scene'=>6,'caption'=>$memory['title']])</div><div class="receipt-scroll">@include('memory-prose')@include('interaction',['id'=>6])<div data-reading-end></div></div><div class="receipt-coaster" aria-hidden="true">☕</div></div>
@break
@case(7)
<div class="butterfly-stage"><div class="panorama-portrait">@include('scene',['scene'=>7,'caption'=>$memory['title']])</div><div class="intimate-copy">@include('memory-prose')<div data-reading-end></div></div><div class="wing-light" aria-hidden="true">✧</div></div>
@break
@case(8)
<div class="journey-stage"><div class="route-scene">@include('scene',['scene'=>8,'caption'=>$memory['title']])<div class="route-compass" aria-hidden="true">N<br>✧</div></div><div class="travel-journal">@include('memory-prose')@include('interaction',['id'=>8])<div data-reading-end></div></div></div>
@break
@case(9)
<div class="birthday-stage"><div class="birthday-spotlight">@include('scene',['scene'=>9,'caption'=>$memory['title']])</div><div class="investigation-note">@include('memory-prose')@include('interaction',['id'=>9])<div data-reading-end></div></div><div class="curling-ribbon" aria-hidden="true">〰</div></div>
@break
@case(10)
<div class="truth-stage"><div class="truth-portrait">@include('scene',['scene'=>10,'caption'=>$memory['title']])</div><div class="unadorned-copy">@include('memory-prose')<div data-reading-end></div></div><span class="truth-rule" aria-hidden="true"></span></div>
@break
@case(11)
<div class="airmail-stage"><div class="postcard-scene">@include('scene',['scene'=>11,'caption'=>$memory['title']])<div class="postmark" aria-hidden="true">✧<br>2026</div></div><div class="airmail-letter">@include('memory-prose')@include('interaction',['id'=>11])<div data-reading-end></div></div></div>
@break
@case(12)
<div class="greenhouse-stage"><div class="botanical-copy">@include('memory-prose')<div data-reading-end></div></div><div class="greenhouse-portrait">@include('scene',['scene'=>12,'caption'=>$memory['title']])</div><div class="greenhouse-arch" aria-hidden="true"></div></div>
@break
@case(13)
<div class="ledger-stage"><div class="ledger-title">@include('memory-prose')</div><div class="ledger-leaf"><div class="ledger-portrait">@include('scene',['scene'=>13,'caption'=>$memory['title']])</div>@include('interaction',['id'=>13])<div data-reading-end></div></div></div>
@break
@case(14)
<div class="workbench-stage"><div class="phone-prototype">@include('scene',['scene'=>14,'caption'=>$memory['title']])<span class="prototype-light" aria-hidden="true"></span></div><div class="tester-notes">@include('memory-prose')@include('interaction',['id'=>14])<div data-reading-end></div></div></div>
@break
@case(15)
<div class="building-stage"><div class="independence-panorama">@include('scene',['scene'=>15,'caption'=>$memory['title']])</div><div class="quiet-caption">@include('memory-prose')<div data-reading-end></div></div></div>
@break
@case(16)
<div class="starlight-stage"><div class="trust-portrait">@include('scene',['scene'=>16,'caption'=>$memory['title']])</div><div class="trust-copy">@include('memory-prose')<div data-reading-end></div></div><span class="trust-constellation" aria-hidden="true">✧</span></div>
@break
@endswitch
@if($memory['id'] === 17)
<div class="bookshelf-stage"><div class="book-portrait"><a href="https://drive.google.com/file/d/1QMB6dSD7OZRRBHV7GLldyg7bipc5mlkR/view?usp=sharing" target="_blank" rel="noopener noreferrer" aria-label="Open KWIGIRA on Google Drive (new tab)"><img class="book-cover" src="{{ asset('images/reading-cover.png') }}" alt="Front cover of the book" width="561" height="813" decoding="async"></a></div><div class="book-margin">@include('memory-prose')<a class="book-reference" href="https://drive.google.com/file/d/1QMB6dSD7OZRRBHV7GLldyg7bipc5mlkR/view?usp=sharing" target="_blank" rel="noopener noreferrer">Read KWIGIRA ↗</a><div data-reading-end></div></div></div>
@endif
