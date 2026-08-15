<?php
$loginShot = 'assets/images/screenshots/01_login.png';
$loginMobileShot = 'assets/images/screenshots/01_login_mobile.png';
$posShot = 'assets/images/screenshots/05_caisse_encaissement.png';
?>
<section id="plateformes" class="saas-platforms" aria-labelledby="plateformes-title">
  <div class="platforms-ambient" aria-hidden="true"></div>
  <div class="container platforms-layout">
    <header class="platforms-intro reveal">
      <p class="platforms-intro__label">Multi-plateforme</p>
      <h2 id="plateformes-title" class="platforms-intro__title">Un ERP. Tous vos appareils.</h2>
      <p class="platforms-intro__text">
        PC, Mac, Linux, iPhone, Android et POS — opérations et données accessibles partout, avec une synchronisation quasi instantanée.
      </p>
    </header>

    <div class="platforms-stage reveal" role="img" aria-label="IM-SYSTEM — connexion sur PC, tablette, smartphone et terminal POS">
      <div class="platforms-device platforms-device--desk">
        <div class="platforms-device__bezel">
          <img
            class="platforms-device__shot"
            src="<?= siteEscape($loginShot) ?>"
            alt="Écran de connexion IM-SYSTEM sur PC"
            loading="lazy"
            decoding="async"
          />
          <span class="platforms-device__pulse" aria-hidden="true"></span>
        </div>
        <div class="platforms-device__base" aria-hidden="true"></div>
      </div>
      <div class="platforms-device platforms-device--tab">
        <div class="platforms-device__bezel">
          <img
            class="platforms-device__shot"
            src="<?= siteEscape($loginShot) ?>"
            alt="Écran de connexion IM-SYSTEM sur tablette"
            loading="lazy"
            decoding="async"
          />
          <span class="platforms-device__pulse" aria-hidden="true"></span>
        </div>
      </div>
      <div class="platforms-device platforms-device--pos" aria-label="Téléphone POS — caisse mobile">
        <div class="platforms-device__bezel platforms-device__bezel--pos">
          <span class="platforms-device__notch" aria-hidden="true"></span>
          <img
            class="platforms-device__shot platforms-device__shot--pos"
            src="<?= siteEscape($posShot) ?>"
            alt="Interface POS IM-SYSTEM sur téléphone"
            loading="lazy"
            decoding="async"
          />
          <span class="platforms-pos__badge">POS</span>
          <span class="platforms-device__pulse" aria-hidden="true"></span>
        </div>
      </div>
      <div class="platforms-device platforms-device--phone">
        <div class="platforms-device__bezel">
          <span class="platforms-device__notch" aria-hidden="true"></span>
          <img
            class="platforms-device__shot platforms-device__shot--login-mobile"
            src="<?= siteEscape($loginMobileShot) ?>"
            alt="Écran de connexion IM-SYSTEM sur smartphone"
            loading="lazy"
            decoding="async"
          />
          <span class="platforms-device__pulse" aria-hidden="true"></span>
        </div>
      </div>
      <div class="platforms-orbit" aria-hidden="true">
        <span class="platforms-orbit__dot"></span>
        <span class="platforms-orbit__dot"></span>
        <span class="platforms-orbit__dot"></span>
      </div>
    </div>

    <ul class="platforms-os reveal" aria-label="Systèmes supportés">
      <li>Windows</li>
      <li>macOS</li>
      <li>Linux</li>
      <li>Android</li>
      <li>iPhone</li>
      <li>iPad</li>
      <li>POS</li>
    </ul>

    <div class="platforms-flow reveal">
      <div class="platforms-flow__step">
        <span class="platforms-flow__kicker">Avec Internet</span>
        <p>Sync quasi instantanée entre tous vos appareils.</p>
      </div>
      <div class="platforms-flow__divider" aria-hidden="true"></div>
      <div class="platforms-flow__step">
        <span class="platforms-flow__kicker">Sans Internet</span>
        <p>Vous continuez à travailler ; la sync reprend au retour du réseau.</p>
      </div>
      <div class="platforms-flow__divider" aria-hidden="true"></div>
      <div class="platforms-flow__step">
        <span class="platforms-flow__kicker">Sur le terrain</span>
        <p>POS sur téléphone en caisse, tablette ou smartphone en mobilité, bureau en direction.</p>
      </div>
    </div>
  </div>
</section>
