<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Liste des colis non livrés</title>
    <style>
        body {
            font-family: Helvetica, Arial, DejaVu Sans, sans-serif;
            font-size: 11px;
            margin: 0;
            padding: 16px;
        }
        .header-table { width: 100%; margin-bottom: 12px; }
        .logo-cell { width: 140px; vertical-align: top; }
        .logo { width: 120px; height: auto; }
        .company-name { font-size: 20px; font-weight: bold; text-align: center; margin-bottom: 4px; }
        .company-details { font-size: 10px; line-height: 1.5; text-align: center; }
        .title-box {
            border: 2px solid #000;
            text-align: center;
            padding: 8px;
            margin: 12px 0;
            font-weight: bold;
            font-size: 16px;
        }
        .filters { margin-bottom: 12px; }
        .filters p { margin: 3px 0; }
        .data-table { width: 100%; border-collapse: collapse; }
        .data-table th {
            background-color: #6b6969;
            color: #fff;
            padding: 6px;
            text-align: center;
            font-size: 11px;
        }
        .data-table td {
            border: 1px solid #ccc;
            padding: 5px;
            text-align: center;
            font-size: 11px;
        }
        .data-table td.left { text-align: left; }
        .total-row td {
            background-color: #000;
            color: #fff;
            font-weight: bold;
            border: none;
            padding: 8px 6px;
        }
        .footer {
            text-align: center;
            font-size: 9px;
            margin-top: 14px;
            padding-top: 8px;
            border-top: 1px solid #ddd;
        }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td class="logo-cell">
                <img src="{{ public_path('img/logo.png') }}" alt="OVL Logo" class="logo">
            </td>
            <td>
                <div class="company-name">OVL DELIVERY SERVICES</div>
                <div class="company-details">
                    Sarl au Capital de 1 000 000 CFA<br>
                    Cocody Riviera Golf en face de l'Ambassade des USA<br>
                    Tel: +225 0787703000 - +2250584528385<br>
                    Email: finance@ovl-delivery.online
                </div>
            </td>
        </tr>
    </table>

    <div class="title-box">Liste des colis non livrés</div>

    <div class="filters">
        <p><strong>Boutique :</strong> {{ $boutique->nom ?? 'Toutes les boutiques' }}</p>
        <p><strong>Commune :</strong> {{ $filtres['commune'] ?: 'Toutes les communes' }}</p>
        <p><strong>Livreur :</strong>
            @if($filtres['livreur_id'] === 'sans')
                Sans livreur attribué
            @elseif($livreur)
                {{ trim(($livreur->nom ?? '') . ' ' . ($livreur->prenoms ?? '')) }}
            @else
                Tous les livreurs
            @endif
        </p>
        <p><strong>Date de réception :</strong>
            @if($filtres['date_debut'] || $filtres['date_fin'])
                {{ $filtres['date_debut'] ? \Carbon\Carbon::parse($filtres['date_debut'])->format('d/m/Y') : '…' }}
                au
                {{ $filtres['date_fin'] ? \Carbon\Carbon::parse($filtres['date_fin'])->format('d/m/Y') : '…' }}
            @else
                Toutes les dates
            @endif
        </p>
        <p><strong>Imprimé le :</strong> {{ now()->format('d/m/Y à H:i') }}</p>
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th>N°</th>
                <th>Communes</th>
                <th>Coût global</th>
                <th>Livraison</th>
                <th>Coût réel</th>
                <th>Boutique</th>
                <th>Livreur</th>
                <th>Date réception</th>
                <th>Date retour</th>
            </tr>
        </thead>
        <tbody>
            @forelse($commandes as $commande)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td class="left">{{ $commande->communes }}</td>
                <td>{{ number_format((int) $commande->cout_global, 0, ',', ' ') }}</td>
                <td>{{ number_format((int) $commande->cout_livraison, 0, ',', ' ') }}</td>
                <td>{{ number_format((int) $commande->cout_reel, 0, ',', ' ') }}</td>
                <td>{{ $commande->client->boutique->nom ?? 'N/A' }}</td>
                <td>
                    @if($commande->livreur)
                        {{ trim($commande->livreur->nom . ' ' . $commande->livreur->prenoms) }}
                    @else
                        Pas de livreur
                    @endif
                </td>
                <td>{{ $commande->date_reception ? $commande->date_reception->format('d/m/Y') : 'N/A' }}</td>
                <td>{{ $commande->date_retour ? $commande->date_retour->format('d/m/Y') : 'Pas encore retourné' }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="9">Aucun colis non livré pour ces critères.</td>
            </tr>
            @endforelse
            @if($commandes->isNotEmpty())
            <tr class="total-row">
                <td colspan="2" style="text-align: right;">Total {{ $totaux['colis'] }} colis</td>
                <td>{{ number_format($totaux['cout_global'], 0, ',', ' ') }}</td>
                <td>{{ number_format($totaux['cout_livraison'], 0, ',', ' ') }}</td>
                <td>{{ number_format($totaux['cout_reel'], 0, ',', ' ') }}</td>
                <td colspan="4"></td>
            </tr>
            @endif
        </tbody>
    </table>

    <div class="footer">OVL Delivery Services — Liste des colis non livrés</div>
</body>
</html>
