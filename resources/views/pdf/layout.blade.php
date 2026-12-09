<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 110px 45px 72px; }
        body { font-family: DejaVu Sans, sans-serif; color: #1a304a; font-size: 10pt; line-height: 1.6; }
        header { position: fixed; top: -78px; left: 0; right: 0; height: 65px; border-bottom: 2px solid #315e93; }
        footer { position: fixed; bottom: -48px; left: 0; right: 0; font-size: 8pt; color: #687b90; border-top: 1px solid #cbd6e2; padding-top: 8px; }
        .brand { color: #15385e; font-size: 13pt; font-weight: bold; }
        .brand-subtitle { color: #6d8094; font-size: 8pt; letter-spacing: .5px; }
        .demo { color: #8a5724; background: #fff4dd; border: 1px solid #ead2a8; padding: 9px 12px; margin: 0 0 27px; font-size: 9pt; }
        h1 { color: #15385e; font-size: 19pt; line-height: 1.25; margin: 0 0 9px; }
        h2 { color: #315e93; font-size: 11pt; margin: 24px 0 8px; }
        .reference { color: #6d8094; font-size: 8pt; margin: 0 0 24px; }
        .identity { border: 1px solid #d8e1eb; background: #f5f8fb; padding: 14px 17px; margin: 0 0 20px; }
        .identity p, .line { margin: 4px 0; }
        .label { color: #677b91; }
        table { border-collapse: collapse; width: 100%; margin-top: 10px; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        th, td { border: 1px solid #d8e1eb; padding: 8px; text-align: left; vertical-align: top; }
        th { background: #eaf1f8; color: #315e93; font-size: 9pt; }
        .numeric { text-align: right; white-space: nowrap; }
        .preserve { white-space: pre-wrap; overflow-wrap: break-word; }
    </style>
</head>
<body>
    <header><div class="brand">Services étudiants</div><div class="brand-subtitle">PORTAIL UNIVERSITAIRE · DOCUMENT ADMINISTRATIF</div></header>
    <footer>Document de démonstration · Référence {{ $demande->reference }} · Version {{ $version }}</footer>
    <div class="demo"><strong>DOCUMENT DE DÉMONSTRATION</strong> — Ce modèle ne constitue pas un document officiel.</div>
    <h1>@yield('titre')</h1>
    <p class="reference">Référence : {{ $demande->reference }} &nbsp;|&nbsp; Généré le {{ $dateGeneration->format('d/m/Y à H:i') }} &nbsp;|&nbsp; Version {{ $version }}</p>
    <div class="identity"><p><span class="label">Nom et prénom :</span> <strong>{{ $etudiant->nom }} {{ $etudiant->prenom }}</strong></p><p><span class="label">Numéro Apogée :</span> {{ $etudiant->apogee }}</p></div>
    @yield('contenu')
</body>
</html>
