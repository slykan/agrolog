<x-guest-layout>
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>

    <form method="POST" action="{{ route('register') }}">
        @csrf

        <!-- Agronom ili savjetnik -->
        <label for="je_savjetnik" class="flex items-start gap-3 rounded-lg border border-gray-200 p-3 mb-4 cursor-pointer has-[:checked]:border-green-600 has-[:checked]:bg-green-50">
            <input id="je_savjetnik" type="checkbox" name="je_savjetnik" value="1" class="mt-0.5 rounded border-gray-300 text-green-700 focus:ring-green-500" @checked(old('je_savjetnik'))>
            <span class="text-sm text-gray-700"><strong class="block text-gray-900">Agronom sam ili savjetnik</strong>Nakon registracije možete pozvati svoje poljoprivrednike.</span>
        </label>

        <!-- Predstavljanje na javnom popisu Gospodarstva -->
        <label id="prezentacija-polje" for="zeli_prezentaciju" class="flex items-start gap-3 rounded-lg border border-gray-200 p-3 mb-4 cursor-pointer has-[:checked]:border-green-600 has-[:checked]:bg-green-50">
            <input id="zeli_prezentaciju" type="checkbox" name="zeli_prezentaciju" value="1" class="mt-0.5 rounded border-gray-300 text-green-700 focus:ring-green-500" @checked(old('zeli_prezentaciju'))>
            <span class="text-sm text-gray-700"><strong class="block text-gray-900">Želim besplatno predstaviti gospodarstvo</strong>Kupci vas pronađu na popisu <a href="{{ route('gospodarstva') }}" target="_blank" class="text-green-700 underline">Gospodarstva</a> po mjestu i onome što nudite, a proizvode možete staviti na Tržnicu. Podatke upisujete nakon registracije, a objavljujemo ih tek kad ih pregledamo.</span>
        </label>

        <!-- Naziv gospodarstva -->
        <div>
            <x-input-label id="naziv-oznaka" for="naziv_gospodarstva" value="Naziv gospodarstva" />
            <x-text-input id="naziv_gospodarstva" class="block mt-1 w-full" type="text" name="naziv_gospodarstva" :value="old('naziv_gospodarstva')" required autofocus />
            <x-input-error :messages="$errors->get('naziv_gospodarstva')" class="mt-2" />
        </div>

        <!-- MIPG -->
        <div id="mipg-polje" class="mt-4">
            <x-input-label for="mipg" value="MIPG broj" />
            <x-text-input id="mipg" class="block mt-1 w-full" type="text" name="mipg" :value="old('mipg')" />
            <x-input-error :messages="$errors->get('mipg')" class="mt-2" />
        </div>

        <!-- OIB -->
        <div class="mt-4">
            <x-input-label for="oib" value="OIB" />
            <x-text-input id="oib" class="block mt-1 w-full" type="text" name="oib" :value="old('oib')" />
            <x-input-error :messages="$errors->get('oib')" class="mt-2" />
        </div>

        <!-- Name -->
        <div class="mt-4">
            <x-input-label for="name" :value="__('Ime i prezime')" />
            <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Email Address -->
        <div class="mt-4">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div class="mt-4">
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />

            <x-text-input id="password_confirmation" class="block mt-1 w-full"
                            type="password"
                            name="password_confirmation" required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <!-- Cloudflare Turnstile -->
        <div class="mt-4">
            <div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}"></div>
            <x-input-error :messages="$errors->get('cf-turnstile-response')" class="mt-2" />
        </div>

        <p class="mt-4 text-xs text-gray-600">Registracijom, i Google računom, prihvaćate <a href="{{ route('uvjeti') }}" target="_blank" class="underline hover:text-gray-900">Uvjete korištenja</a>. Kako obrađujemo podatke, piše u <a href="{{ route('privacy') }}" target="_blank" class="underline hover:text-gray-900">Pravilima privatnosti</a>.</p>

        <div class="flex items-center justify-end mt-4">
            <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500" href="{{ route('login') }}">
                {{ __('Already registered?') }}
            </a>

            <x-primary-button class="ms-4">
                {{ __('Register') }}
            </x-primary-button>
        </div>
    </form>

    <div class="mt-4">
        <div class="relative flex items-center">
            <div class="flex-grow border-t border-gray-300"></div>
            <span class="mx-3 text-sm text-gray-500">ili</span>
            <div class="flex-grow border-t border-gray-300"></div>
        </div>
        <a id="google-registracija" href="{{ route('auth.google') }}"
           class="mt-3 flex w-full items-center justify-center gap-3 rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50 transition">
            <svg class="h-5 w-5" viewBox="0 0 24 24">
                <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/>
                <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/>
                <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l3.66-2.84z" fill="#FBBC05"/>
                <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"/>
            </svg>
            Registracija s Google računom
        </a>
        @if(\App\Support\AppleLogin::enabled())
        <a id="apple-registracija" href="{{ route('auth.apple') }}"
           class="mt-3 flex w-full items-center justify-center gap-3 rounded-md bg-black px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-gray-800 transition">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M16.37 12.6c-.02-2.3 1.88-3.41 1.97-3.46-1.07-1.57-2.74-1.78-3.33-1.8-1.42-.14-2.77.83-3.49.83-.72 0-1.83-.81-3-.79-1.55.02-2.97.9-3.77 2.28-1.6 2.78-.41 6.9 1.15 9.16.76 1.1 1.67 2.34 2.87 2.3 1.15-.05 1.58-.75 2.97-.75 1.39 0 1.78.75 3 .72 1.24-.02 2.02-1.12 2.78-2.23.87-1.28 1.23-2.52 1.25-2.58-.03-.01-2.39-.92-2.4-3.68zM14.08 5.85c.64-.77 1.07-1.85.95-2.92-.92.04-2.03.61-2.69 1.38-.59.68-1.11 1.77-.97 2.82 1.02.08 2.07-.52 2.71-1.28z"/></svg>
            Registracija s Apple računom
        </a>
        @endif
    </div>

    <script>
        (function () {
            var kvacica = document.getElementById('je_savjetnik');
            var google = document.getElementById('google-registracija');
            var googleAdresa = google.getAttribute('href');
            var apple = document.getElementById('apple-registracija');
            var appleAdresa = apple ? apple.getAttribute('href') : null;
            var prezentacija = document.getElementById('zeli_prezentaciju');
            function primijeni() {
                document.getElementById('naziv-oznaka').textContent = kvacica.checked ? 'Naziv tvrtke ili ime' : 'Naziv gospodarstva';
                document.getElementById('mipg-polje').style.display = kvacica.checked ? 'none' : '';
                // savjetnik se ne predstavlja kao gospodarstvo
                document.getElementById('prezentacija-polje').style.display = kvacica.checked ? 'none' : '';
                var parametri = [];
                if (kvacica.checked) parametri.push('savjetnik=1');
                else if (prezentacija.checked) parametri.push('prezentacija=1');
                google.setAttribute('href', googleAdresa + (parametri.length ? '?' + parametri.join('&') : ''));
                if (apple) apple.setAttribute('href', appleAdresa + (parametri.length ? '?' + parametri.join('&') : ''));
            }
            kvacica.addEventListener('change', primijeni);
            prezentacija.addEventListener('change', primijeni);
            primijeni();
        })();
    </script>
</x-guest-layout>
