<svg viewBox="0 0 600 400" role="img" aria-labelledby="scene-{{ $scene }}" class="scene">
<title id="scene-{{ $scene }}">{{ $caption }}</title>
<defs><pattern id="paper-{{ $scene }}" width="24" height="24" patternUnits="userSpaceOnUse"><circle cx="2" cy="2" r="1" fill="#D8B46A" opacity=".16"/></pattern></defs>
<rect width="600" height="400" rx="150" fill="#ede8d6"/><rect width="600" height="400" fill="url(#paper-{{ $scene }})"/>
<path d="M40 335 Q280 300 565 335" fill="none" stroke="#c4b99f" stroke-width="3"/>
<g fill="#d8b46a"><path d="M85 66l6 16 17 4-17 6-6 17-5-17-17-6 17-4z"/><path d="M490 53l4 12 13 4-13 4-4 13-4-13-12-4 12-4z"/></g>
<!-- Bill: locs, round glasses, forest green shirt. -->
<g transform="translate(105 85)"><path d="M6 247q0-93 66-93t66 93" fill="#183d35"/><rect x="54" y="123" width="33" height="45" rx="12" fill="#78462f"/>
<ellipse cx="70" cy="86" rx="48" ry="60" fill="#8e583b"/><g stroke="#30251f" stroke-width="13" stroke-linecap="round"><path d="M25 85V36q0-35 30-25M38 57V16M55 39V5M73 33V3M91 40V9M108 65V27M118 85V43"/></g>
<g fill="none" stroke="#e5c995" stroke-width="4"><circle cx="48" cy="88" r="18"/><circle cx="92" cy="88" r="18"/><path d="M66 86h8M20 83l10 3"/></g><g fill="#30251f"><circle cx="48" cy="89" r="3"/><circle cx="92" cy="89" r="3"/></g><path d="M56 120q16 13 32-2" fill="none" stroke="#38261f" stroke-width="3" stroke-linecap="round"/>
<path d="M24 205l49 23 59-10" fill="none" stroke="#8e583b" stroke-width="17" stroke-linecap="round"/></g>
<!-- Gisele: natural hair, warm red shirt, notebook and curious smile. -->
<g transform="translate(345 103)"><path d="M-5 230q2-87 61-87t70 87" fill="#b94d45"/><path d="M40 137v23q20 15 35 0v-28" fill="#925b3e"/><g fill="#33271f"><circle cx="57" cy="49" r="54"/><circle cx="23" cy="26" r="27"/><circle cx="83" cy="11" r="30"/><circle cx="100" cy="43" r="27"/></g><ellipse cx="57" cy="86" rx="43" ry="54" fill="#a66b46"/><path d="M15 67Q44 56 65 29Q84 65 101 62" fill="#33271f"/><g fill="#33271f"><circle cx="40" cy="85" r="4"/><circle cx="76" cy="85" r="4"/></g><path d="M42 109q17 19 32-2" fill="#fff6e5" stroke="#633b2c" stroke-width="2"/><circle cx="22" cy="103" r="5" fill="#d8b46a"/><path d="M7 195l43 20 49-18" fill="none" stroke="#a66b46" stroke-width="15" stroke-linecap="round"/></g>
@if(in_array($scene, [1,2,4,15]))
<g transform="translate(224 210)"><rect width="126" height="90" rx="5" fill="#80604a"/><rect x="8" y="8" width="110" height="70" rx="3" fill="#fff6e5"/>
@if($scene === 2)<path d="M20 24h45m-25 16h60m-15 17h26" stroke="#b94d45" stroke-width="10"/>@else<path d="M24 24h73M24 40h54M24 56h63" stroke="#d8b46a" stroke-width="5"/>@endif
<path d="M-12 91h150l-13 10H0z" fill="#183d35"/></g>
@if($scene === 1)<g transform="translate(277 75)" stroke="#80604a" stroke-width="3" fill="#fff6e5"><circle r="27"/><path d="M0-27v-8m-8-1h16M0 0V-18M0 0l13 6"/></g>@endif
@if($scene === 4)<g transform="translate(432 275) rotate(-12)"><rect width="67" height="64" rx="3" fill="#d8b46a"/><path d="M12 12h42M12 25h30M12 38h38M12 51h27" stroke="#80604a" stroke-width="2"/></g>@endif
@if($scene === 15)<path d="M450 303l25-22 20 22m-20-22v45" stroke="#d8b46a" stroke-width="5" fill="none"/>@endif
@elseif($scene === 10)
<g stroke="#80604a" stroke-width="2"><path d="M235 72h116v62h-64l-20 18v-18h-32z" fill="#fff6e5"/><path d="M255 95h73m-73 15h45"/><path d="M400 177h106v51h-48l-17 16v-16h-41z" fill="#fff6e5"/><path d="M417 196h69"/><path d="M394 166l15 16m82-9 16-15" stroke="#b94d45" stroke-width="7"/></g>
@elseif($scene === 14)
<g transform="translate(267 173)"><rect width="64" height="117" rx="11" fill="#183d35"/><rect x="6" y="15" width="52" height="85" rx="2" fill="#fff6e5"/><circle cx="32" cy="108" r="4" fill="#d8b46a"/><path d="M25 53l-9 9 9 9m15-18 9 9-9 9" stroke="#d8b46a" stroke-width="3" fill="none"/></g>
@elseif($scene === 12)
<g stroke="#183d35" stroke-width="4" fill="#769074"><path d="M280 285v-65q-38 0-34-31 35-1 34 31m0 25q37-2 36-33-37 0-36 33"/><path d="M260 285h40l-7 35h-26z" fill="#b94d45"/><path d="M326 307v-23q27 0 25-23-26 0-25 23"/><path d="M312 307h30l-5 22h-20z" fill="#d8b46a"/></g>
@elseif($scene === 13)
<g transform="translate(243 186) rotate(-7)"><path d="M0 0h104v122l-9-7-9 7-10-7-10 7-10-7-10 7-10-7-10 7-10-7-16 7z" fill="#fffaf0" stroke="#d8b46a" stroke-width="2"/><path d="M18 25h68m-68 20h40m-40 20h54m-54 20h45" stroke="#80604a" stroke-width="3"/><circle cx="79" cy="98" r="12" fill="#183d35"/><path d="M73 98l4 4 8-9" fill="none" stroke="#fff6e5" stroke-width="2"/></g>
@elseif($scene === 5)
<g stroke="#d8b46a" stroke-width="4" fill="#fff6e5"><path d="M270 90q-27-40 3-49t29 49l-9 16h-15z"/><path d="M277 115h20m-18 8h16"/><path d="M267 33l-7-14m49 25 16-6m-75 31-17 2"/></g>
@elseif($scene === 7)
<g fill="#b94d45" class="butterflies"><path d="M291 85q-43-38-29 6-30 29 28 9 43 30 30-8 27-35-29-7z"/><path d="M490 180q-31-30-23 4-22 21 21 9 33 21 23-7 20-27-21-6z"/></g>
@elseif($scene === 8)
<g><path d="M240 175h95" stroke="#80604a" stroke-dasharray="5 6" stroke-width="3"/><rect x="255" y="205" width="74" height="44" rx="8" fill="#d8b46a"/><text x="292" y="232" text-anchor="middle" font-size="14" fill="#183d35">700 RWF</text><text x="285" y="160" text-anchor="middle" fill="#80604a">5 metres</text></g>
@elseif($scene === 11)
<path d="M253 110l47-10 34-51 13 3-15 49 39 1-1 10-43 7-19 24-10-1 7-24-51 5z" fill="#d8b46a"/>
@elseif($scene === 16)
<path d="M293 110l14 32 35 3-27 24 8 35-30-18-31 18 8-35-26-24 35-3z" fill="#d8b46a" class="trust-star"/>
@elseif($scene === 3)
<g font-family="Georgia" font-size="24" text-anchor="middle"><path d="M235 177h125v90H235z" fill="#fff6e5" stroke="#d8b46a" stroke-width="2"/><text x="298" y="208" fill="#183d35">PHP</text><text x="298" y="232" fill="#80604a" font-size="13">versus</text><text x="298" y="256" fill="#b94d45">React</text></g>
@elseif($scene === 6)
<g transform="translate(250 172)"><ellipse cx="43" cy="70" rx="52" ry="18" fill="#fff6e5" stroke="#d8b46a" stroke-width="3"/><path d="M-5 66a48 48 0 0196 0z" fill="#d8b46a"/><circle cx="43" cy="14" r="7" fill="#80604a"/><text x="43" y="111" text-anchor="middle" font-size="13" fill="#80604a">ONE LUNCH · UNPAID</text></g>
@else
<g transform="translate(255 180)"><rect y="26" width="78" height="75" rx="3" fill="#b94d45"/><path d="M39 25v76M0 45h78" stroke="#d8b46a" stroke-width="12"/><path d="M38 24Q-8-14 13-14t25 38q45-38 47-18T38 24" fill="none" stroke="#d8b46a" stroke-width="7"/></g>
@endif
</svg>
