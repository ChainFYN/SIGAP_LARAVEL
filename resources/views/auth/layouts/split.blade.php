<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'SIGAP Warga | Kab. Jember')</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            50: '#fff7ed', 100: '#ffedd5', 500: '#f97316',
                            600: '#ea580c', 700: '#c2410c', 800: '#9a3412', 900: '#7c2d12',
                        },
                        navy: {
                            700: '#131c6e',
                            800: '#0f172a',
                            900: '#0b1329',
                            950: '#050a18',
                        },
                    }
                }
            }
        }
    </script>

    <!-- FontAwesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- jQuery (needed for dynamic kecamatan/desa dropdowns) -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .blue-btn {
            background: linear-gradient(135deg, #1D4ED8 0%, #2563EB 60%, #3B82F6 100%);
            box-shadow: 0 8px 24px -4px rgba(37, 99, 235, 0.38);
        }
        .blue-btn:hover {
            background: linear-gradient(135deg, #1E40AF 0%, #1D4ED8 60%, #2563EB 100%);
            box-shadow: 0 12px 28px -4px rgba(37, 99, 235, 0.48);
        }
    </style>
    @stack('styles')
</head>
<body class="h-full antialiased text-slate-800 bg-white">

<div class="flex min-h-screen">

    {{-- ============================================================ --}}
    {{-- LEFT PANEL (2/3) — Road construction scene + large readable logo --}}
    {{-- ============================================================ --}}
    <div class="hidden lg:flex lg:w-2/3 relative overflow-hidden flex-col items-center justify-center bg-[#FCFEFF] lg:sticky lg:top-0 lg:h-screen">

        {{-- TOP SKY LAYER: Soft cyan glow, concentric pastel sun arcs, skyline, tower cranes, clouds, winding road --}}
        <svg class="absolute top-0 left-0 w-full h-[50%] pointer-events-none" viewBox="0 -10 600 350" preserveAspectRatio="xMidYMin slice" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <radialGradient id="skyGlow" cx="88%" cy="10%" r="85%">
                    <stop offset="0%" stop-color="#D5F0F4" stop-opacity="0.90"/>
                    <stop offset="50%" stop-color="#EAF7F8" stop-opacity="0.65"/>
                    <stop offset="100%" stop-color="#FCFEFF" stop-opacity="0"/>
                </radialGradient>
                <linearGradient id="cloud1Grad" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0%" stop-color="#39A7BD"/>
                    <stop offset="100%" stop-color="#7CD4DF"/>
                </linearGradient>
                <linearGradient id="cloud2Grad" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0%" stop-color="#4BB6C9"/>
                    <stop offset="100%" stop-color="#9BE0E8"/>
                </linearGradient>
                <linearGradient id="cloud3Grad" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0%" stop-color="#FFFFFF" stop-opacity="0.95"/>
                    <stop offset="100%" stop-color="#E2F4F7"/>
                </linearGradient>
            </defs>

            <!-- Soft cyan-mint sky wash on top-right -->
            <rect y="-10" width="600" height="350" fill="url(#skyGlow)"/>

            <!-- Concentric warm sun arcs in top-right corner -->
            <circle cx="564" cy="36" r="220" fill="#FFF1DF" fill-opacity="0.55"/>
            <circle cx="564" cy="36" r="165" fill="#FFC599" fill-opacity="0.45"/>
            <circle cx="564" cy="36" r="116" fill="#FFDFC2" fill-opacity="0.55"/>
            <circle cx="564" cy="36" r="74" fill="#FF9F76" fill-opacity="0.55"/>

            <!-- Faint city skyline silhouettes on upper-right -->
            <g opacity="0.55" fill="#B5DDE3">
                <rect x="336" y="162" width="18" height="38" rx="2"/>
                <rect x="372" y="146" width="22" height="54" rx="2"/>
                <rect x="414" y="170" width="16" height="30" rx="2"/>
                <rect x="450" y="138" width="24" height="62" rx="2"/>
                <rect x="498" y="156" width="20" height="44" rx="2"/>
                <rect x="540" y="150" width="22" height="50" rx="2"/>
            </g>

            <!-- Tower crane 1 -->
            <g stroke="#9ACFD8" stroke-opacity="0.7" stroke-linecap="round" fill="none">
                <line x1="468" y1="200" x2="468" y2="126" stroke-width="2"/>
                <line x1="464" y1="200" x2="466" y2="126" stroke-width="1.4"/>
                <line x1="488" y1="130" x2="406" y2="132" stroke-width="2.2"/>
                <line x1="468" y1="114" x2="414" y2="132" stroke-width="1.1"/>
                <line x1="468" y1="114" x2="488" y2="130" stroke-width="1.1"/>
                <line x1="428" y1="131" x2="428" y2="150" stroke-width="1.1"/>
            </g>

            <!-- Tower crane 2 -->
            <g stroke="#AAD9E1" stroke-opacity="0.65" stroke-linecap="round" fill="none">
                <line x1="546" y1="200" x2="546" y2="146" stroke-width="2"/>
                <line x1="542" y1="200" x2="544" y2="146" stroke-width="1.4"/>
                <line x1="560" y1="150" x2="502" y2="152" stroke-width="2"/>
                <line x1="546" y1="138" x2="508" y2="152" stroke-width="1"/>
                <line x1="546" y1="138" x2="560" y2="150" stroke-width="1"/>
                <line x1="517" y1="151" x2="517" y2="166" stroke-width="1"/>
            </g>

            <!-- Stylized flat-bottomed clouds -->
            <path d="M420,145 A19,19 0 0,1 437,120 A23,23 0 0,1 467,105 A21,21 0 0,1 497,118 A17,17 0 0,1 516,145 Z" fill="url(#cloud1Grad)"/>
            <path d="M58,189 A17,17 0 0,1 73,165 A20,20 0 0,1 99,148 A18,18 0 0,1 125,160 A15,15 0 0,1 142,189 Z" fill="url(#cloud2Grad)"/>
            <path d="M274,98 A10,10 0 0,1 283,84 A12,12 0 0,1 298,72 A11,11 0 0,1 313,82 A9,9 0 0,1 325,98 Z" fill="url(#cloud3Grad)"/>

            <!-- Subtle winding road loop on upper-left edge -->
            <path d="M-12,56 Q72,40 66,112 A22,22 0 0,1 18,112 L-12,112" fill="none" stroke="#94A3B8" stroke-opacity="0.20" stroke-width="20" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M-12,56 Q72,40 66,112 A22,22 0 0,1 18,112 L-12,112" fill="none" stroke="white" stroke-opacity="0.65" stroke-width="2" stroke-dasharray="7 14" stroke-linecap="round"/>
        </svg>

        {{-- BOTTOM SCENE LAYER: Extra headroom (-100) so tripod, roadwork & STOP signs are never clipped on wide 2/3 panels --}}
        <svg class="absolute bottom-0 left-0 w-full h-[48%] pointer-events-none" viewBox="0 -100 600 285" preserveAspectRatio="xMidYMax slice" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <linearGradient id="hillGrad" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stop-color="#C8DE6B"/>
                    <stop offset="100%" stop-color="#A3C94B"/>
                </linearGradient>
                <linearGradient id="sandGrad" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stop-color="#F6C358"/>
                    <stop offset="100%" stop-color="#E39E2B"/>
                </linearGradient>
            </defs>

            <!-- Curved green hill -->
            <path d="M0,87 Q300,43 600,81 L600,185 L0,185 Z" fill="url(#hillGrad)"/>

            <!-- Road barrier (left) -->
            <g>
                <line x1="56" y1="73" x2="56" y2="51" stroke="#CBD5E1" stroke-width="2.5" stroke-linecap="round"/>
                <line x1="88" y1="73" x2="88" y2="51" stroke="#CBD5E1" stroke-width="2.5" stroke-linecap="round"/>
                <rect x="51" y="47" width="42" height="11" rx="2" fill="white"/>
                <clipPath id="barrierClip"><rect x="51" y="47" width="42" height="11" rx="2"/></clipPath>
                <g clip-path="url(#barrierClip)">
                    <polygon points="43,58 48,58 54,47 49,47" fill="#E04F3E"/>
                    <polygon points="53,58 58,58 64,47 59,47" fill="#E04F3E"/>
                    <polygon points="63,58 68,58 74,47 69,47" fill="#E04F3E"/>
                    <polygon points="73,58 78,58 84,47 79,47" fill="#E04F3E"/>
                    <polygon points="83,58 88,58 94,47 89,47" fill="#E04F3E"/>
                </g>
            </g>

            <!-- Sand pile 1 + Shovel (left) -->
            <path d="M97,83 Q114,61 131,83 Z" fill="url(#sandGrad)"/>
            <g transform="translate(102,79) rotate(-20)">
                <line x1="0" y1="-6" x2="0" y2="-28" stroke="#8B5A2B" stroke-width="2.5" stroke-linecap="round"/>
                <line x1="-3" y1="-28" x2="3" y2="-28" stroke="#475569" stroke-width="2.5" stroke-linecap="round"/>
                <polygon points="-5,-8 5,-8 3,2 -3,2" fill="#94A3B8"/>
            </g>

            <!-- Surveying tripod + leveling staff (center-left) -->
            <g>
                <line x1="204" y1="41" x2="194" y2="75" stroke="#E5C17B" stroke-width="2.5" stroke-linecap="round"/>
                <line x1="204" y1="41" x2="214" y2="75" stroke="#E5C17B" stroke-width="2.5" stroke-linecap="round"/>
                <line x1="204" y1="41" x2="204" y2="73" stroke="#CBA052" stroke-width="2.5" stroke-linecap="round"/>
                <rect x="198" y="29" width="12" height="11" rx="2" fill="#E59E23"/>
                <circle cx="204" cy="35" r="3" fill="#334155"/>
                <rect x="218" y="45" width="4.5" height="30" fill="white" stroke="#94A3B8" stroke-width="0.8"/>
                <rect x="218.5" y="48" width="3.5" height="2.5" fill="#E04F3E"/>
                <rect x="218.5" y="54" width="3.5" height="2.5" fill="#E04F3E"/>
                <rect x="218.5" y="60" width="3.5" height="2.5" fill="#E04F3E"/>
                <rect x="218.5" y="66" width="3.5" height="2.5" fill="#E04F3E"/>
            </g>

            <!-- Roadwork warning sign -->
            <g>
                <line x1="324" y1="65" x2="324" y2="35" stroke="#E2E8F0" stroke-width="2.5"/>
                <polygon points="324,21 337,44 311,44" fill="white" stroke="#E04F3E" stroke-width="2.8" stroke-linejoin="round"/>
                <circle cx="323" cy="35" r="2.2" fill="#1E293B"/>
                <line x1="323" y1="37" x2="327" y2="43" stroke="#1E293B" stroke-width="2" stroke-linecap="round"/>
            </g>

            <!-- STOP sign -->
            <g>
                <line x1="378" y1="63" x2="378" y2="29" stroke="#E2E8F0" stroke-width="2.8"/>
                <polygon points="390,15 384,8 372,8 366,15 366,27 372,34 384,34 390,27" fill="#E04F3E" stroke="white" stroke-width="1.6"/>
                <text x="378" y="24" text-anchor="middle" fill="white" font-size="7" font-weight="900" letter-spacing="0.3" font-family="Plus Jakarta Sans, sans-serif">STOP</text>
            </g>

            <!-- Sand pile 2 + Excavator (right) -->
            <path d="M423,79 Q444,54 465,79 Z" fill="url(#sandGrad)"/>
            <g>
                <rect x="485" y="71" width="38" height="9" rx="4.5" fill="#334155"/>
                <rect x="490" y="73.5" width="28" height="4" rx="2" fill="#64748B"/>
                <rect x="492" y="54" width="26" height="13" rx="3" fill="#F5A623"/>
                <rect x="494" y="56" width="10" height="8" rx="2" fill="#93C5FD"/>
                <polyline points="492,60 480,45 470,61" fill="none" stroke="#D98218" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round"/>
                <polygon points="470,61 463,64 467,71 473,66" fill="#475569"/>
            </g>

            <!-- Asphalt road band -->
            <path d="M0,115 Q300,103 600,113 L600,185 L0,185 Z" fill="#7B8191"/>
            <rect x="0" y="133" width="600" height="52" fill="#636877"/>

            <!-- Pothole patches -->
            <ellipse cx="168" cy="147" rx="26" ry="5" fill="#4F5461"/>
            <ellipse cx="432" cy="151" rx="32" ry="5.5" fill="#4F5461"/>

            <!-- White dashed lane line -->
            <line x1="8" y1="133" x2="592" y2="133" stroke="white" stroke-opacity="0.9" stroke-width="3" stroke-dasharray="18 14" stroke-linecap="round"/>

            <!-- Traffic cones -->
            <g transform="translate(270,131)">
                <rect x="-9" y="-2" width="18" height="4" rx="1.5" fill="#334155"/>
                <polygon points="-7,-1 -2,-22 2,-22 7,-1" fill="#F97316"/>
                <clipPath id="cone1Clip"><polygon points="-7,-1 -2,-22 2,-22 7,-1"/></clipPath>
                <g clip-path="url(#cone1Clip)">
                    <rect x="-8" y="-16" width="16" height="4" fill="#1E293B"/>
                    <rect x="-8" y="-9" width="16" height="4" fill="#1E293B"/>
                </g>
            </g>
            <g transform="translate(540,125) scale(0.8)">
                <rect x="-9" y="-2" width="18" height="4" rx="1.5" fill="#334155"/>
                <polygon points="-7,-1 -2,-22 2,-22 7,-1" fill="#F97316"/>
                <clipPath id="cone2Clip"><polygon points="-7,-1 -2,-22 2,-22 7,-1"/></clipPath>
                <g clip-path="url(#cone2Clip)">
                    <rect x="-8" y="-16" width="16" height="4" fill="#1E293B"/>
                    <rect x="-8" y="-9" width="16" height="4" fill="#1E293B"/>
                </g>
            </g>

            <!-- Hazard stripe (bottom-right) -->
            <clipPath id="hazardClip"><polygon points="432,185 600,171 600,178 492,185"/></clipPath>
            <g clip-path="url(#hazardClip)">
                <rect x="420" y="167" width="180" height="24" fill="#FACC15"/>
                <polygon points="430,185 437,185 445,167 438,167" fill="#1E293B"/>
                <polygon points="444,185 451,185 459,167 452,167" fill="#1E293B"/>
                <polygon points="458,185 465,185 473,167 466,167" fill="#1E293B"/>
                <polygon points="472,185 479,185 487,167 480,167" fill="#1E293B"/>
                <polygon points="486,185 493,185 501,167 494,167" fill="#1E293B"/>
                <polygon points="500,185 507,185 515,167 508,167" fill="#1E293B"/>
                <polygon points="514,185 521,185 529,167 522,167" fill="#1E293B"/>
                <polygon points="528,185 535,185 543,167 536,167" fill="#1E293B"/>
                <polygon points="542,185 549,185 557,167 550,167" fill="#1E293B"/>
                <polygon points="556,185 563,185 571,167 564,167" fill="#1E293B"/>
                <polygon points="570,185 577,185 585,167 578,167" fill="#1E293B"/>
                <polygon points="584,185 591,185 599,167 592,167" fill="#1E293B"/>
            </g>
        </svg>

        {{-- Centered Large SIGAP Diamond Logo & Compact Readable Title --}}
        <div class="relative z-10 flex flex-col items-center text-center px-10 pb-36 xl:pb-44 max-w-md">
            <div class="mb-3">
                <svg viewBox="0 0 120 120" class="w-48 h-48 xl:w-60 xl:h-60 drop-shadow-[0_20px_35px_rgba(15,23,42,0.16)]" xmlns="http://www.w3.org/2000/svg">
                    <path d="M60 5 L115 60 L60 115 L5 60 Z" fill="#FDE047" stroke="#EAB308" stroke-width="3" stroke-linejoin="round"/>
                    <path d="M60 15 L105 60 L60 105 L15 60 Z" fill="none" stroke="#1E293B" stroke-width="3.2" stroke-linejoin="round"/>
                    <g transform="translate(60,60)" stroke="#1E293B" stroke-linecap="round" stroke-linejoin="round">
                        <!-- Wrench -->
                        <line x1="-15" y1="15" x2="14" y2="-14" stroke-width="4.8"/>
                        <circle cx="16" cy="-16" r="6.5" fill="#FDE047" stroke-width="3.8"/>
                        <line x1="17" y1="-17" x2="20" y2="-20" stroke="#FDE047" stroke-width="4.2"/>
                        <!-- Screwdriver -->
                        <line x1="-16" y1="-16" x2="15" y2="15" stroke-width="4.8"/>
                        <path d="M-21 -12 L-12 -21 L-7 -16 L-16 -7 Z" fill="#1E293B"/>
                    </g>
                </svg>
            </div>

            <div class="bg-[#FCFEFF]/85 backdrop-blur-[2px] px-5 py-2 rounded-2xl">
                <h1 class="text-2xl xl:text-3xl font-extrabold text-slate-900 tracking-tight">SIGAP</h1>
                <span class="mt-0.5 block text-[11px] font-bold text-blue-700 tracking-widest uppercase">
                    Kabupaten Jember
                </span>
                <p class="text-xs font-medium text-slate-600 mt-1 max-w-xs leading-relaxed">
                    Sistem Informasi Pelaporan Kerusakan Jalan &amp; Infrastruktur Daerah
                </p>
            </div>
        </div>
    </div>


    {{-- ============================================================ --}}
    {{-- RIGHT PANEL (1/3) — Clean, centered, airy Auth Form          --}}
    {{-- ============================================================ --}}
    <div class="flex-1 lg:w-1/3 lg:flex-none flex flex-col justify-between bg-white lg:border-l lg:border-slate-100 px-6 py-8 sm:px-10 lg:px-8 xl:px-12 relative overflow-y-auto">
        {{-- Main Auth Area --}}
        <div class="w-full @yield('form_max_width', 'max-w-sm') mx-auto my-auto py-4">
            {{-- Mobile/Tablet Diamond SIGAP Logo (hidden on desktop since it sits in the left 2/3 panel) --}}
            <div class="mx-auto mb-4 w-20 h-20 flex items-center justify-center lg:hidden">
                <svg viewBox="0 0 80 80" class="w-20 h-20 drop-shadow-md" xmlns="http://www.w3.org/2000/svg">
                    <path d="M40 4 L76 40 L40 76 L4 40 Z" fill="#FDE047" stroke="#EAB308" stroke-width="2" stroke-linejoin="round"/>
                    <path d="M40 10 L70 40 L40 70 L10 40 Z" fill="none" stroke="#1E293B" stroke-width="2.2" stroke-linejoin="round"/>
                    <g transform="translate(40,40)" stroke="#1E293B" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="-10" y1="10" x2="10" y2="-10" stroke-width="3.2"/>
                        <circle cx="11" cy="-11" r="4.5" fill="#FDE047" stroke-width="2.6"/>
                        <line x1="-11" y1="-11" x2="10" y2="10" stroke-width="3.2"/>
                        <path d="M-14 -8 L-8 -14 L-5 -11 L-11 -5 Z" fill="#1E293B"/>
                    </g>
                </svg>
            </div>
            @yield('content')
        </div>

        {{-- Footer --}}
        <p class="text-center text-[11px] text-slate-400 pt-4">
            &copy; {{ date('Y') }} Dinas PUPR Kabupaten Jember
        </p>
    </div>

</div>

@stack('scripts')
</body>
</html>
