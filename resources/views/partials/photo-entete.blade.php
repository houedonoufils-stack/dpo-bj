{{-- Photo du haut d'une page (même style que le diaporama de l'accueil).
     Utilisation : @include('partials.photo-entete', ['photo' => 'accompagnement', 'alt' => '…']) --}}
<div class="entete-photo">
    <div class="deco deco-or" aria-hidden="true"></div>
    <div class="deco deco-bleu" aria-hidden="true"></div>
    <img src="{{ asset('images/accueil/'.$photo.'.webp') }}"
         @if (is_file(public_path('images/accueil/'.$photo.'-700.webp')))
             srcset="{{ asset('images/accueil/'.$photo.'-700.webp') }} 700w, {{ asset('images/accueil/'.$photo.'.webp') }} 1200w"
             sizes="(max-width: 900px) 92vw, 540px"
         @endif
         width="1200" height="960" alt="{{ $alt }}" fetchpriority="high">
</div>
