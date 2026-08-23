<?php
$demoPageMode = !empty($demoPageMode);
$contactTitle = $demoPageMode ? 'Réservez votre créneau' : 'Parlons de votre projet';
$contactLead = $demoPageMode
    ? 'Indiquez votre organisation et votre ville — nous vous recontactons sous 24–48 h ouvrées.'
    : 'Démo personnalisée, devis ou question technique — notre équipe INVESTEE-GROUP vous répond depuis l\'un de nos 7 bureaux en RDC.';
?>
<section id="contact" class="<?= $demoPageMode ? 'contact-section--demo' : '' ?>">
  <div class="container">
    <div class="contact-layout reveal">
      <?php if (!$demoPageMode): ?>
      <div class="contact-info">
        <span class="label-tag">Contact</span>
        <h2><?= siteEscape($contactTitle) ?></h2>
        <p><?= siteEscape($contactLead) ?></p>
        <div class="contact-cards">
          <div class="contact-card">
            <div class="contact-card-icon">&#9993;</div>
            <div><strong>Email</strong><a href="mailto:<?= siteEscape($app['contact_email']) ?>"><?= siteEscape($app['contact_email']) ?></a></div>
          </div>
          <div class="contact-card">
            <div class="contact-card-icon">&#128222;</div>
            <div><strong>Téléphone / WhatsApp</strong><a href="https://wa.me/<?= siteEscape($app['whatsapp']) ?>"><?= siteEscape($app['contact_phone']) ?></a></div>
          </div>
          <div class="contact-card">
            <div class="contact-card-icon">&#127760;</div>
            <div><strong>Application</strong><a href="<?= siteEscape($app['platform_url']) ?>" target="_blank" rel="noopener"><?= siteEscape(preg_replace('#^https?://#', '', (string)($app['platform_url'] ?? 'app.imsystem.cd'))) ?></a></div>
          </div>
          <div class="contact-card contact-card-offices">
            <div class="contact-card-icon">&#128205;</div>
            <div>
              <strong>Nos bureaux en RDC</strong>
              <div class="offices-inline">
                <?php foreach ($app['offices'] as $city): ?>
                <span><?= siteEscape($city) ?></span>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
        </div>
        <div class="share-row" style="justify-content:flex-start;margin-top:24px">
          <button type="button" id="copyLink">Copier le lien</button>
          <button type="button" id="shareWa">WhatsApp</button>
        </div>
      </div>
      <?php endif; ?>
      <form class="contact-form" id="contactForm" novalidate>
        <h3 class="contact-form-title"><?= $demoPageMode ? 'Formulaire de démo' : 'Demande de démo / devis' ?></h3>
        <?php if ($demoPageMode): ?>
        <p class="contact-form-lead"><?= siteEscape($contactLead) ?></p>
        <?php endif; ?>
        <div id="formAlert" class="form-alert" style="display:none"></div>
        <?= siteCsrfField() ?>
        <div class="hp-field" aria-hidden="true" style="position:absolute;left:-9999px;height:0;overflow:hidden">
          <label for="website_url">Site web</label>
          <input type="text" id="website_url" name="website_url" tabindex="-1" autocomplete="off" />
        </div>
        <div class="form-grid">
          <div class="form-group"><label for="full_name">Nom complet *</label><input type="text" id="full_name" name="full_name" required maxlength="150" /></div>
          <div class="form-group"><label for="email">Email *</label><input type="email" id="email" name="email" required maxlength="180" /></div>
          <div class="form-group"><label for="phone">Téléphone</label><input type="tel" id="phone" name="phone" maxlength="50" placeholder="+243..." /></div>
          <div class="form-group"><label for="company">Organisation</label><input type="text" id="company" name="company" maxlength="150" /></div>
          <div class="form-group full">
            <label for="subject">Sujet *</label>
            <select id="subject" name="subject" required>
              <option value="">Choisir</option>
              <option value="Demonstration IM-SYSTEM"<?= $demoPageMode ? ' selected' : '' ?>>Demande de démonstration</option>
              <option value="Devis IM-SYSTEM">Demande de devis</option>
              <option value="Partenariat">Devenir partenaire</option>
              <option value="Support technique">Support technique</option>
            </select>
          </div>
          <div class="form-group full">
            <label for="message">Message *</label>
            <textarea id="message" name="message" required maxlength="5000" placeholder="Secteur, ville, nombre de sites, modules souhaités (caisse, école, hôtel...)"></textarea>
          </div>
        </div>
        <p class="form-privacy">En envoyant ce formulaire, vous acceptez notre <a href="<?= siteEscape(sitePageHref('politique-confidentialite')) ?>">politique de confidentialité</a>.</p>
        <button type="submit" class="btn btn-primary btn-block" style="margin-top:8px">Envoyer ma demande</button>
      </form>
    </div>
  </div>
</section>
