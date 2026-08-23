<!-- Assistant chat IM-SYSTEM -->
<div class="im-chat" id="imChat" aria-live="polite">
  <div class="im-chat-panel" id="imChatPanel" hidden role="dialog" aria-label="Assistant IM-SYSTEM">
    <header class="im-chat-header">
      <div class="im-chat-header-bg" aria-hidden="true"></div>
      <div class="im-chat-header-inner">
        <div class="im-chat-header-info">
          <span class="im-chat-avatar" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/></svg>
          </span>
          <div>
            <strong>Assistant IM-SYSTEM</strong>
            <span class="im-chat-status"><span class="im-chat-dot"></span> En ligne &middot; réponse instantanée</span>
          </div>
        </div>
        <button type="button" class="im-chat-close" id="imChatClose" aria-label="Fermer">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
        </button>
      </div>
      <p class="im-chat-header-sub">Tarifs, demo, modules et support INVESTEE-GROUP</p>
    </header>

    <div class="im-chat-body">
      <div class="im-chat-messages" id="imChatMessages">
        <div class="im-chat-welcome" id="imChatWelcome">
          <div class="im-chat-welcome-card">
            <span class="im-chat-welcome-icon" aria-hidden="true">&#128075;</span>
            <h3>Bienvenue !</h3>
            <p>Posez votre question ou choisissez une suggestion ci-dessous.</p>
          </div>
        </div>
      </div>
      <div class="im-chat-typing" id="imChatTyping" hidden aria-live="polite">
        <span class="im-chat-typing-avatar" aria-hidden="true">IM</span>
        <span class="im-chat-typing-dots"><span></span><span></span><span></span></span>
      </div>
    </div>

    <div class="im-chat-footer-area">
      <div class="im-chat-chips" id="imChatChips"></div>
      <form class="im-chat-lead" id="imChatLead" hidden>
        <?= siteCsrfField() ?>
        <div class="hp-field" aria-hidden="true" style="position:absolute;left:-9999px;height:0;overflow:hidden">
          <input type="text" name="website_url" tabindex="-1" autocomplete="off" />
        </div>
        <div class="im-chat-lead-head">
          <strong>Demande de rappel</strong>
          <span>Un conseiller vous recontacte rapidement</span>
        </div>
        <div class="im-chat-lead-grid">
          <input type="text" name="full_name" placeholder="Nom complet *" required />
          <input type="email" name="email" placeholder="Email *" required />
          <input type="tel" name="phone" placeholder="Telephone" />
          <textarea name="message" rows="2" placeholder="Votre besoin (secteur, modules, sites...)"></textarea>
        </div>
        <button type="submit" class="im-chat-btn im-chat-btn--primary">Envoyer ma demande</button>
      </form>
      <form class="im-chat-composer" id="imChatForm">
        <div class="im-chat-input-wrap">
          <input type="text" id="imChatInput" placeholder="Ecrivez ici..." autocomplete="off" maxlength="500" aria-label="Votre message" />
          <button type="submit" class="im-chat-send" id="imChatSend" aria-label="Envoyer">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z"/></svg>
          </button>
        </div>
      </form>
      <div class="im-chat-foot">
        <a href="https://wa.me/<?= siteEscape($app['whatsapp']) ?>" target="_blank" rel="noopener" class="im-chat-foot-btn im-chat-foot-btn--wa">
          <svg viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z"/><path d="M12 0C5.373 0 0 5.373 0 12c0 2.625.846 5.059 2.284 7.034L.789 23.492a.5.5 0 00.614.614l4.458-1.495A11.95 11.95 0 0012 24c6.627 0 12-5.373 12-12S18.627 0 12 0zm0 21.818a9.78 9.78 0 01-4.99-1.364l-.357-.212-2.642.886.886-2.578-.233-.375A9.818 9.818 0 0112 2.182 9.818 9.818 0 0121.818 12 9.818 9.818 0 0112 21.818z"/></svg>
          WhatsApp
        </a>
        <a href="#contact" class="im-chat-foot-btn">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16v16H4z"/><path d="M22 6l-10 7L2 6"/></svg>
          Contact
        </a>
        <a href="<?= siteEscape(siteTryAppUrl()) ?>" target="_blank" rel="noopener" class="im-chat-foot-btn im-chat-foot-btn--demo" data-cta="try_app_chat">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="5 3 19 12 5 21 5 3"/></svg>
          Essayer l'app
        </a>
      </div>
    </div>
  </div>

  <button type="button" class="im-chat-launcher" id="imChatToggle" aria-expanded="false" aria-controls="imChatPanel">
    <span class="im-chat-launcher-ring" aria-hidden="true"></span>
    <span class="im-chat-launcher-icon im-chat-launcher-icon--open" aria-hidden="true">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>
    </span>
    <span class="im-chat-launcher-icon im-chat-launcher-icon--close" hidden aria-hidden="true">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
    </span>
    <span class="im-chat-launcher-text">
      <strong>Assistant</strong>
      <small>IM-SYSTEM</small>
    </span>
    <span class="im-chat-badge" id="imChatBadge">1</span>
  </button>
</div>