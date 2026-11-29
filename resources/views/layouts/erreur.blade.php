{{-- Pages d'erreur aux couleurs du Téléthon.
     Volontairement sans en-tête de connexion : une erreur 500 ne doit pas dépendre de la session ni de la base. --}}
<!DOCTYPE html>
<html lang="fr">
	<head>
		<meta charset="UTF-8">
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<title>Téléthon 2026 – Erreur @yield('code_erreur')</title>

		@vite(['resources/css/telethon.scss', 'resources/css/telethon_form.scss'])
	</head>

	{{-- Les vues errors/*.blade.php utilisent les variables de couleur HypAIR : on les relie aux couleurs Téléthon --}}
	<style>
		.telethon-erreur {
			--couleur_accentuation_air: var(--yellow);
			--couleur_police_primaire: var(--black);
			--couleur_police_secondaire: var(--black);
			justify-content: center;
		}
		.telethon-erreur .telethon-main {
			flex: 0;
			text-align: center;
		}
		.telethon-erreur .telethon-main h1 {
			font-family: 'Montserrat', sans-serif !important;
		}
		.telethon-erreur .bouton.primaire {
			display: inline-block;
		}
		.telethon-erreur .logo-erreur {
			width: 90px;
			height: 90px;
			object-fit: contain;
		}
	</style>

	<body style="margin: 0;">
		<div class="home telethon-layout telethon-erreur">
			<main class="telethon-main">
				<section>
					<a href="/"><img class="logo-erreur" src="/images/telethon/logo.png" alt="Téléthon"></a>
					@yield('content')
				</section>
			</main>
		</div>
	</body>
</html>
