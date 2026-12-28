@props(['name','size'=>20])
@php
$paths=[
'heart'=>'M12 21 3 12C-3 4 8-1 12 6C16-1 27 4 21 12Z',
'bell'=>'M3 17V16L5 13V9A7 7 0 0 1 19 9V13L21 16V17ZM10 21Q12 23 14 21',
'chat'=>'M3 4H21V17H10L4 21V17H3Z M8 10H16',
'star'=>'M12 2 15 8 22 9 17 14 18 21 12 18 6 21 7 14 2 9 9 8Z',
'list'=>'M4 5h1m4 0h12M4 12h1m4 0h12M4 19h1m4 0h12',
'diagonal'=>'M5 19 19 5M6 5h13v13',
'clock'=>'M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0M12 7v5l3 2',
'folder'=>'M2 6q0-2 2-2h5l3 3h8q2 0 2 2v9q0 2-2 2H4q-2 0-2-2z',
'grid'=>'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
'home'=>'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
'docs'=>'M6 2h8l5 5v15H5V2zM14 2v6h5M9 12h6M9 16h5',
'users'=>'M12 8a4 4 0 1 1-8 0 4 4 0 0 1 8 0ZM1 20v-1q0-4 7-4t7 4v1M16 5q5 3 0 6M18 15q5 1 5 5',
'exit'=>'M10 4H4v16h6M10 12h12m-5-5 5 5-5 5',
'plus'=>'M4 12h16M12 4v16',
'close'=>'m6 6 12 12M6 18 18 6',
'next'=>'m9 6 6 6-6 6',
'arrow'=>'M3 12h18m-5-5 5 5-5 5',
'back'=>'M21 12H3m5-5-5 5 5 5',
'check'=>'m4 12 5 5L20 6',
'copy'=>'M8 8h12v13H8zM4 16H3V3h12v1',
'print'=>'M6 9V3h12v6M6 16H2V9h20v7h-4M6 14h12v7H6z',
'send'=>'M2 10 22 2l-8 20-4-8zM10 14 22 2',
'search'=>'M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0M15 15l6 6',
'calendar'=>'M3 5h18v16H3zM3 10h18M7 3v4M17 3v4',
'link'=>'m9 15 6-6M7 11l-3 3a4.25 4.25 0 0 0 6 6l3-3m-2-10 3-3a4.25 4.25 0 0 1 6 6l-3 3',
];
@endphp
<svg aria-hidden="true" width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" fill="none" stroke-linejoin="round" stroke-linecap="round"><path d="{{ $paths[$name] }}"/></svg>
