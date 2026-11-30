# Instructions

- Following Playwright test failed.
- Explain why, be concise, respect Playwright best practices.
- Provide a snippet of code with the fix, if possible.

# Test info

- Name: escrow_delivery_flow.spec.ts >> Epsilon E2E • Copie, Mes infos/RIB auto, Scanner QR caméra & Audit Glass Shell >> 2. Mes infos (mot de passe requis), Virements automatiques avec/sans RIB, snapshot figé, paiement & rejet Admin
- Location: tests\e2e\escrow_delivery_flow.spec.ts:287:5

# Error details

```
Test timeout of 90000ms exceeded.
```

```
Error: page.goto: net::ERR_ABORTED; maybe frame was detached?
Call log:
  - navigating to "http://epsilon.local/dashboard/mes-infos", waiting until "load"

```

# Page snapshot

```yaml
- generic [ref=f27e3]:
  - complementary [ref=f27e4]:
    - generic [ref=f27e5]:
      - link "Epsilon Espace Membre" [ref=f27e7] [cursor=pointer]:
        - /url: http://epsilon.local
        - generic [ref=f27e12]:
          - generic [ref=f27e13]: Epsilon
          - generic [ref=f27e14]: Espace Membre
      - link "add_circle Publier une annonce" [ref=f27e16] [cursor=pointer]:
        - /url: http://epsilon.local/annonces/create
        - generic [ref=f27e17]: add_circle
        - generic [ref=f27e18]: Publier une annonce
      - navigation "Navigation Membre" [ref=f27e19]:
        - link "dashboard Tableau de bord" [ref=f27e20] [cursor=pointer]:
          - /url: http://epsilon.local/dashboard
          - generic [ref=f27e21]: dashboard
          - generic [ref=f27e22]: Tableau de bord
        - link "inventory_2 Mes annonces 0" [ref=f27e23] [cursor=pointer]:
          - /url: http://epsilon.local/dashboard?tab=mes-annonces
          - generic [ref=f27e24]:
            - generic [ref=f27e25]: inventory_2
            - generic [ref=f27e26]: Mes annonces
          - generic [ref=f27e27]: "0"
        - link "person Mon Profil" [ref=f27e28] [cursor=pointer]:
          - /url: http://epsilon.local/dashboard?tab=profil
          - generic [ref=f27e29]: person
          - generic [ref=f27e30]: Mon Profil
        - link "chat Messagerie 0" [ref=f27e31] [cursor=pointer]:
          - /url: http://epsilon.local/dashboard/messages
          - generic [ref=f27e32]:
            - generic [ref=f27e33]: chat
            - generic [ref=f27e34]: Messagerie
          - generic [ref=f27e35]: "0"
        - link "shopping_cart Mon panier 0" [ref=f27e36] [cursor=pointer]:
          - /url: http://epsilon.local/dashboard/panier
          - generic [ref=f27e37]:
            - generic [ref=f27e38]: shopping_cart
            - generic [ref=f27e39]: Mon panier
          - generic [ref=f27e40]: "0"
        - link "receipt_long Mes commandes" [ref=f27e41] [cursor=pointer]:
          - /url: http://epsilon.local/dashboard/commandes
          - generic [ref=f27e42]:
            - generic [ref=f27e43]: receipt_long
            - generic [ref=f27e44]: Mes commandes
        - link "currency_exchange Remboursements" [ref=f27e45] [cursor=pointer]:
          - /url: http://epsilon.local/dashboard/remboursements
          - generic [ref=f27e46]:
            - generic [ref=f27e47]: currency_exchange
            - generic [ref=f27e48]: Remboursements
        - link "payments Mes transactions" [ref=f27e49] [cursor=pointer]:
          - /url: http://epsilon.local/dashboard/transactions
          - generic [ref=f27e50]:
            - generic [ref=f27e51]: payments
            - generic [ref=f27e52]: Mes transactions
        - link "favorite Mes favoris 0" [ref=f27e53] [cursor=pointer]:
          - /url: http://epsilon.local/dashboard/favoris
          - generic [ref=f27e54]:
            - generic [ref=f27e55]: favorite
            - generic [ref=f27e56]: Mes favoris
          - generic [ref=f27e57]: "0"
        - link "flag Signalements 0" [ref=f27e58] [cursor=pointer]:
          - /url: http://epsilon.local/dashboard/signalements
          - generic [ref=f27e59]:
            - generic [ref=f27e60]: flag
            - generic [ref=f27e61]: Signalements
          - generic [ref=f27e62]: "0"
        - link "storefront Ma page client public" [ref=f27e63] [cursor=pointer]:
          - /url: http://epsilon.local/page-client
          - generic [ref=f27e64]: storefront
          - generic [ref=f27e65]: Ma page client public
        - generic [ref=f27e66]:
          - generic [ref=f27e67]:
            - generic [ref=f27e68]: routine
            - generic [ref=f27e69]: Luminosité
          - generic [ref=f27e70]:
            - button "Mode clair" [ref=f27e71] [cursor=pointer]:
              - generic [ref=f27e72]: light_mode
            - button "Mode sombre" [ref=f27e73] [cursor=pointer]:
              - generic [ref=f27e74]: dark_mode
    - generic [ref=f27e75]:
      - generic [ref=f27e76]:
        - generic [ref=f27e77]: P
        - generic [ref=f27e78]:
          - generic [ref=f27e79]: Paul Acheteur
          - generic [ref=f27e80]: Compte Client
      - generic [ref=f27e81]:
        - link "Aller sur le site public" [ref=f27e82] [cursor=pointer]:
          - /url: http://epsilon.local
          - generic [ref=f27e83]: public
        - button "Partager Epsilon" [ref=f27e84] [cursor=pointer]:
          - generic [ref=f27e85]: share
        - link "Contacter l'assistance par e-mail" [ref=f27e86] [cursor=pointer]:
          - /url: mailto:amenouglofrancesco0@gmail.com?subject=Assistance%20Client%20Epsilon
          - generic [ref=f27e87]: mail
        - link "Assistance WhatsApp" [ref=f27e88] [cursor=pointer]:
          - /url: https://wa.me/22870756785?text=Bonjour%20l'assistance%20Epsilon,%20j'ai%20besoin%20d'aide.
          - generic [ref=f27e89]: support_agent
      - button "logout Déconnexion" [ref=f27e91] [cursor=pointer]:
        - generic [ref=f27e92]: logout
        - generic [ref=f27e93]: Déconnexion
  - generic [ref=f27e94]:
    - banner [ref=f27e95]:
      - generic [ref=f27e97]:
        - generic "Espace Membre" [ref=f27e98]: shield_person
        - generic [ref=f27e101]: "|"
        - generic [ref=f27e102]: Bienvenue, Paul
      - generic [ref=f27e103]:
        - link "Messagerie" [ref=f27e104] [cursor=pointer]:
          - /url: http://epsilon.local/dashboard/messages
          - generic [ref=f27e105]: chat
        - link "Mes favoris" [ref=f27e106] [cursor=pointer]:
          - /url: http://epsilon.local/dashboard/favoris
          - generic [ref=f27e107]: favorite
        - link "Mon panier" [ref=f27e108] [cursor=pointer]:
          - /url: http://epsilon.local/dashboard/panier
          - generic [ref=f27e109]: shopping_cart
        - button "Changer de langue" [ref=f27e111] [cursor=pointer]:
          - generic [ref=f27e112]: 🇫🇷
          - generic [ref=f27e113]: FR
          - generic [ref=f27e114]: expand_more
        - link "Accueil Public" [ref=f27e115] [cursor=pointer]:
          - /url: http://epsilon.local
          - generic [ref=f27e116]: home
        - link "P Paul" [ref=f27e118] [cursor=pointer]:
          - /url: http://epsilon.local/page-client
          - generic [ref=f27e119]: P
          - generic [ref=f27e120]: Paul
    - main [ref=f27e121]:
      - generic [ref=f27e122]:
        - generic [ref=f27e123]:
          - generic [ref=f27e124]:
            - generic [ref=f27e125]:
              - heading "Mes commandes & livraisons" [level=1] [ref=f27e126]
              - generic [ref=f27e127]: Séquestre Stripe
            - paragraph [ref=f27e128]: Suivez vos paiements par carte bancaire, téléchargez vos reçus PDF et retrouvez vos codes de confirmation à 6 chiffres.
          - generic [ref=f27e129]:
            - link "currency_exchange Remboursements" [ref=f27e130] [cursor=pointer]:
              - /url: http://epsilon.local/dashboard/remboursements
              - generic [ref=f27e131]: currency_exchange
              - generic [ref=f27e132]: Remboursements
            - link "payments Mes transactions" [ref=f27e133] [cursor=pointer]:
              - /url: http://epsilon.local/dashboard/transactions
              - generic [ref=f27e134]: payments
              - generic [ref=f27e135]: Mes transactions
        - tablist [ref=f27e136]:
          - tab "shopping_bag Mes achats (1)" [selected] [ref=f27e137] [cursor=pointer]:
            - generic [ref=f27e138]: shopping_bag
            - generic [ref=f27e139]: Mes achats (1)
        - generic [ref=f27e141]:
          - generic [ref=f27e142]:
            - generic [ref=f27e143]:
              - generic [ref=f27e144]:
                - generic [ref=f27e145]: EPS-20261129-85C208
                - generic [ref=f27e146]:
                  - generic [ref=f27e147]: verified_user
                  - generic [ref=f27e148]: Payée sous séquestre
              - paragraph [ref=f27e149]: 29/11/2026 à 17:52 • VISA •••• 4242
            - generic [ref=f27e150]:
              - generic [ref=f27e151]:
                - generic [ref=f27e152]: Total commande
                - generic [ref=f27e153]: 25 000 FCFA
              - link "picture_as_pdf Reçu PDF" [ref=f27e154] [cursor=pointer]:
                - /url: http://epsilon.local/dashboard/commandes/69/recu
                - generic [ref=f27e155]: picture_as_pdf
                - generic [ref=f27e156]: Reçu PDF
          - generic [ref=f27e157]:
            - generic [ref=f27e158]:
              - generic [ref=f27e159]:
                - generic [ref=f27e160]:
                  - generic [ref=f27e161]: Kofi Alpha • EPS-20261129-85C208
                  - generic [ref=f27e162]:
                    - generic [ref=f27e163]: local_shipping
                    - generic [ref=f27e164]: En préparation
                - generic [ref=f27e165]: 15 000 FCFA
              - list [ref=f27e166]:
                - listitem [ref=f27e167]:
                  - generic [ref=f27e168]:
                    - text: MacBook Alpha 6b0c6621e9586
                    - strong [ref=f27e169]: (x1)
                  - generic [ref=f27e170]: 15 000 FCFA
              - generic [ref=f27e171]:
                - generic [ref=f27e172]:
                  - generic [ref=f27e173]: Votre code secret de remise en main propre
                  - paragraph [ref=f27e174]: Ne le communiquez au livreur qu'après inspection de votre colis.
                - generic [ref=f27e175]: "779946"
              - generic [ref=f27e176]:
                - group [ref=f27e177]:
                  - generic "Signaler un problème / Ouvrir un litige" [ref=f27e178] [cursor=pointer]
                - link "currency_exchange Demander un remboursement" [ref=f27e179] [cursor=pointer]:
                  - /url: http://epsilon.local/dashboard/remboursements
                  - generic [ref=f27e180]: currency_exchange
                  - generic [ref=f27e181]: Demander un remboursement
            - generic [ref=f27e182]:
              - generic [ref=f27e183]:
                - generic [ref=f27e184]:
                  - generic [ref=f27e185]: Ama Beta • EPS-20261129-85C208
                  - generic [ref=f27e186]:
                    - generic [ref=f27e187]: local_shipping
                    - generic [ref=f27e188]: En préparation
                - generic [ref=f27e189]: 10 000 FCFA
              - list [ref=f27e190]:
                - listitem [ref=f27e191]:
                  - generic [ref=f27e192]:
                    - text: Casque Beta 6b0c6621e9586
                    - strong [ref=f27e193]: (x1)
                  - generic [ref=f27e194]: 10 000 FCFA
              - generic [ref=f27e195]:
                - generic [ref=f27e196]:
                  - generic [ref=f27e197]: Votre code secret de remise en main propre
                  - paragraph [ref=f27e198]: Ne le communiquez au livreur qu'après inspection de votre colis.
                - generic [ref=f27e199]: "675683"
              - generic [ref=f27e200]:
                - group [ref=f27e201]:
                  - generic "Signaler un problème / Ouvrir un litige" [ref=f27e202] [cursor=pointer]
                - link "currency_exchange Demander un remboursement" [ref=f27e203] [cursor=pointer]:
                  - /url: http://epsilon.local/dashboard/remboursements
                  - generic [ref=f27e204]: currency_exchange
                  - generic [ref=f27e205]: Demander un remboursement
```

# Test source

```ts
  269 |         expect(resendMails.seller_a_emails).toHaveLength(1);
  270 | 
  271 |         const csrfA = await sellerAPage.locator('meta[name="csrf-token"]').getAttribute('content');
  272 |         const secondResend = await sellerAPage.request.post(`/dashboard/validation/${scA.id}/renvoyer-email`, {
  273 |             headers: { 'X-CSRF-TOKEN': csrfA || '', Accept: 'application/json' },
  274 |         });
  275 |         expect(secondResend.status()).toBe(429);
  276 | 
  277 |         // Recu PDF & zéro Colis # côté client
  278 |         await buyerPage.goto('/dashboard/commandes');
  279 |         expect(await buyerPage.locator('body').innerText()).not.toMatch(/Colis\s*#\d+/i);
  280 |         const pdfRes = await buyerPage.request.get(`/dashboard/commandes/${order.id}/recu`);
  281 |         expect(pdfRes.status()).toBe(200);
  282 |         expect((await pdfRes.body()).subarray(0, 4).toString('utf8')).toBe('%PDF');
  283 | 
  284 |         (fixture as any).multiOrder = { order, scA, scB };
  285 |     });
  286 | 
  287 |     test('2. Mes infos (mot de passe requis), Virements automatiques avec/sans RIB, snapshot figé, paiement & rejet Admin', async ({ browser, request }) => {
  288 |         const { scA, scB } = (fixture as any).multiOrder;
  289 | 
  290 |         // Vendeur A renseigne son RIB dans Mes infos -> mauvais mot de passe refusé, bon mot de passe accepté
  291 |         await sellerAPage.goto('/dashboard/mes-infos');
  292 |         await expect(sellerAPage.locator('#mes-infos-rib-status')).toContainText('RIB manquant');
  293 | 
  294 |         await sellerAPage.fill('#form-mes-infos-rib input[name="titulaire"]', 'Kofi Alpha');
  295 |         await sellerAPage.fill('#form-mes-infos-rib input[name="nom_banque"]', 'Orabank Togo');
  296 |         await sellerAPage.fill('#form-mes-infos-rib input[name="rib"]', 'TG53TG001234567890123456');
  297 |         await sellerAPage.fill('#form-mes-infos-rib input[name="pays"]', 'Togo');
  298 |         await sellerAPage.fill('#form-mes-infos-rib input[name="current_password"]', 'MauvaisMdp999!');
  299 |         await sellerAPage.click('#btn-save-mes-infos-rib');
  300 |         await sellerAPage.waitForLoadState('networkidle');
  301 |         await expect(sellerAPage.locator('#mes-infos-rib-status')).toContainText('RIB manquant');
  302 | 
  303 |         const ribMailOffset = helper('log_offset').offset;
  304 |         await sellerAPage.fill('#form-mes-infos-rib input[name="titulaire"]', 'Kofi Alpha');
  305 |         await sellerAPage.fill('#form-mes-infos-rib input[name="nom_banque"]', 'Orabank Togo');
  306 |         await sellerAPage.fill('#form-mes-infos-rib input[name="rib"]', 'TG53TG001234567890123456');
  307 |         await sellerAPage.fill('#form-mes-infos-rib input[name="pays"]', 'Togo');
  308 |         await sellerAPage.fill('#form-mes-infos-rib input[name="current_password"]', fixture.password);
  309 |         await sellerAPage.click('#btn-save-mes-infos-rib');
  310 |         await sellerAPage.waitForLoadState('networkidle');
  311 | 
  312 |         await expect(sellerAPage.locator('#mes-infos-rib-status')).toContainText('RIB renseigné');
  313 |         await expect(sellerAPage.locator('#sidebar-mes-infos-rib-badge')).toHaveCount(0);
  314 |         expect(await sellerAPage.locator('body').innerText()).toContain('•••• 3456');
  315 |         expect(await sellerAPage.locator('body').innerText()).not.toContain('TG53TG001234567890123456');
  316 | 
  317 |         const ribMails = helper('emails_since', ribMailOffset, fixture.seller_a.email, '', '');
  318 |         expect(ribMails.seller_a_emails.length).toBeGreaterThanOrEqual(1);
  319 | 
  320 |         // Vendeur A régénère le lien scA ; Livreur valide scA -> Auto Payout + VirementEnCoursMail (pas encore « versés »)
  321 |         await sellerAPage.goto('/dashboard/validation');
  322 |         sellerAPage.once('dialog', (d) => d.accept());
  323 |         await sellerAPage.click(`[data-testid="regenerate-link-${scA.id}"]`);
  324 |         await sellerAPage.waitForLoadState('networkidle');
  325 |         const updatedScA = helper('sc_by_id', scA.id);
  326 | 
  327 |         const courierCtx = await browser.newContext({ viewport: { width: 390, height: 844 } });
  328 |         const courierPage = await courierCtx.newPage();
  329 | 
  330 |         const autoMailOffset = helper('log_offset').offset;
  331 |         await courierPage.goto(`/livraison/valider/${updatedScA.delivery_token}`);
  332 |         for (let i = 0; i < 6; i++) {
  333 |             await courierPage.fill(`#otp-${i}`, scA.delivery_code[i]);
  334 |         }
  335 |         await courierPage.click('#btn-submit-delivery-code');
  336 |         await expect(courierPage.locator('#courier-confirmed-card')).toContainText('Livraison confirmée ✅');
  337 | 
  338 |         const scAAfter = helper('sc_by_id', scA.id);
  339 |         expect(scAAfter.statut).toBe('livree');
  340 |         expect(scAAfter.auto_payout).toBeTruthy();
  341 |         expect(scAAfter.auto_payout.auto).toBe(true);
  342 |         expect(scAAfter.auto_payout.statut).toBe('demande');
  343 |         expect(scAAfter.auto_payout.rib_snapshot).toBe('TG53TG001234567890123456');
  344 |         expect(scAAfter.virement_en_cours_notifie_at).toBeTruthy();
  345 | 
  346 |         const autoMails = helper('emails_since', autoMailOffset, fixture.seller_a.email, '', '');
  347 |         expect(autoMails.seller_a_emails).toHaveLength(1);
  348 |         expect(autoMails.seller_a_emails[0].subject).toMatch(/Virement en cours/i);
  349 |         expect(autoMails.seller_a_emails[0].body).not.toMatch(/ont été versés/i);
  350 | 
  351 |         // Vendeur B SANS RIB valide scB -> pas d'auto payout, solde disponible = 10000, mail invitant à ajouter RIB
  352 |         const bMailOffset = helper('log_offset').offset;
  353 |         await courierPage.goto(`/livraison/valider/${scB.delivery_token}`);
  354 |         for (let i = 0; i < 6; i++) {
  355 |             await courierPage.fill(`#otp-${i}`, scB.delivery_code[i]);
  356 |         }
  357 |         await courierPage.click('#btn-submit-delivery-code');
  358 |         await expect(courierPage.locator('#courier-confirmed-card')).toBeVisible();
  359 |         await courierCtx.close();
  360 | 
  361 |         const scBAfter = helper('sc_by_id', scB.id);
  362 |         expect(scBAfter.auto_payout).toBeNull();
  363 |         const bMails = helper('emails_since', bMailOffset, '', fixture.seller_b.email, '');
  364 |         expect(bMails.seller_b_emails).toHaveLength(1);
  365 |         expect(bMails.seller_b_emails[0].body).toMatch(/Mes infos/i);
  366 | 
  367 |         // Vendeur A modifie son RIB malgré le virement en cours -> autorisé, mais snapshot du virement existant reste figé !
  368 |         await sellerAPage.waitForTimeout(1100);
> 369 |         await sellerAPage.goto('/dashboard/mes-infos');
      |                           ^ Error: page.goto: net::ERR_ABORTED; maybe frame was detached?
  370 |         const detailsUpdate = sellerAPage.locator('details:has(form[data-testid^="form-update-rib-"])').first();
  371 |         await detailsUpdate.locator('summary').click();
  372 |         await detailsUpdate.locator('input[name="rib"]').fill('TG99TG009999888877776666');
  373 |         await detailsUpdate.locator('input[name="current_password"]').fill(fixture.password);
  374 |         await detailsUpdate.locator('button[type="submit"]').click();
  375 |         await sellerAPage.waitForLoadState('networkidle');
  376 |         expect(await sellerAPage.locator('body').innerText()).toContain('•••• 6666');
  377 | 
  378 |         const scACheckSnapshot = helper('sc_by_id', scA.id);
  379 |         expect(scACheckSnapshot.auto_payout.rib_snapshot).toBe('TG53TG001234567890123456');
  380 | 
  381 |         // Admin Retraits voit Auto + RIB complet + badge « RIB modifié » et paie -> VirementEffectueMail (1 fois)
  382 |         const payoutId = scACheckSnapshot.auto_payout.id;
  383 |         await adminPage.goto('/admin/retraits');
  384 |         const payoutCard = adminPage.locator(`[data-admin-payout-id="${payoutId}"]`);
  385 |         await expect(payoutCard).toBeVisible();
  386 |         const cardText = await payoutCard.innerText();
  387 |         expect(cardText).toMatch(/Auto/i);
  388 |         expect(cardText).toContain('TG53TG001234567890123456');
  389 |         expect(cardText).toMatch(/RIB modifié/i);
  390 | 
  391 |         const payMailOffset = helper('log_offset').offset;
  392 |         await adminPage.click(`#btn-approve-payout-${payoutId}`);
  393 |         await adminPage.waitForLoadState('networkidle');
  394 |         await adminPage.locator(`[data-admin-payout-id="${payoutId}"] input[name="reference_virement"]`).fill('VIR-AUTO-E2E-001');
  395 |         await adminPage.locator(`#btn-pay-payout-${payoutId}`).click();
  396 |         await adminPage.waitForLoadState('networkidle');
  397 | 
  398 |         const paidMails = helper('emails_since', payMailOffset, fixture.seller_a.email, '', '');
  399 |         expect(paidMails.seller_a_emails).toHaveLength(1);
  400 |         expect(paidMails.seller_a_emails[0].subject).toMatch(/Virement bancaire effectué/i);
  401 |         expect(paidMails.seller_a_emails[0].body).toContain('VIR-AUTO-E2E-001');
  402 |         expect(helper('sc_by_id', scA.id).auto_payout.notification_payee_at).toBeTruthy();
  403 | 
  404 |         // Commande 2 Vendeur A -> Auto payout puis Rejet Admin -> fonds rendus au solde disponible + email court
  405 |         const { order: order2 } = await addItemsToCartAndCheckout(
  406 |             buyerPage,
  407 |             request,
  408 |             fixture.buyer.id,
  409 |             [fixture.annonce_a.id],
  410 |             15000
  411 |         );
  412 |         const scA2 = order2.sous_commandes[0];
  413 |         const rejCtx = await browser.newContext();
  414 |         const rejPage = await rejCtx.newPage();
  415 |         await rejPage.goto(`/livraison/valider/${scA2.delivery_token}`);
  416 |         for (let i = 0; i < 6; i++) await rejPage.fill(`#otp-${i}`, scA2.delivery_code[i]);
  417 |         await rejPage.click('#btn-submit-delivery-code');
  418 |         await expect(rejPage.locator('#courier-confirmed-card')).toBeVisible();
  419 |         await rejCtx.close();
  420 | 
  421 |         const payout2Id = helper('sc_by_id', scA2.id).auto_payout.id;
  422 |         const rejectMailOffset = helper('log_offset').offset;
  423 |         await adminPage.goto('/admin/retraits');
  424 |         const rejectCard = adminPage.locator(`[data-admin-payout-id="${payout2Id}"]`);
  425 |         await rejectCard.locator('input[name="motif_rejet"]').fill('IBAN temporairement indisponible');
  426 |         await rejectCard.locator(`#btn-reject-payout-${payout2Id}`).click();
  427 |         await adminPage.waitForLoadState('networkidle');
  428 | 
  429 |         const snapAfterReject = helper('state_snapshot', fixture.seller_a.id, fixture.seller_b.id, fixture.annonce_a.id, fixture.annonce_b.id, fixture.buyer.id);
  430 |         expect(snapAfterReject.wallet_a.solde_disponible).toBe(15000);
  431 |         expect(snapAfterReject.wallet_a.solde_retrait_en_cours).toBe(0);
  432 |         const rejMails = helper('emails_since', rejectMailOffset, fixture.seller_a.email, '', '');
  433 |         expect(rejMails.seller_a_emails).toHaveLength(1);
  434 |         expect(rejMails.seller_a_emails[0].subject).toMatch(/Virement rejeté/i);
  435 |         expect(rejMails.seller_a_emails[0].body).toContain('IBAN temporairement indisponible');
  436 |         expect(snapAfterReject.reconcile.ok).toBe(true);
  437 |     });
  438 | 
  439 |     test('3. Scanner QR caméra local (Permissions-Policy, fake stream Chrome, refus caméra, code masqué côté vendeur) + Remboursement 72h', async ({ request }) => {
  440 |         const baseURL = process.env.APP_URL || 'http://epsilon.local';
  441 | 
  442 |         // Permissions-Policy HTTP header vérifié
  443 |         const hdrRes = await request.get('/');
  444 |         expect(hdrRes.headers()['permissions-policy'] || '').toContain('camera=(self)');
  445 | 
  446 |         const { order: orderCam } = await addItemsToCartAndCheckout(
  447 |             buyerPage,
  448 |             request,
  449 |             fixture.buyer.id,
  450 |             [fixture.annonce_a.id],
  451 |             15000
  452 |         );
  453 |         const scCam = orderCam.sous_commandes[0];
  454 | 
  455 |         // En contexte HTTP non sécurisé (http://epsilon.local sans flag), le scanner affiche le message HTTPS clair + fallback
  456 |         await sellerAPage.goto('/dashboard/validation');
  457 |         await sellerAPage.click(`[data-testid="scanner-qr-sc-${scCam.id}"]`);
  458 |         await sellerAPage.click('#eps-scanner-allow-btn');
  459 |         await expect(sellerAPage.locator('#eps-scanner-error-screen')).toContainText(/HTTPS/i);
  460 |         await sellerAPage.click('#eps-scanner-close-btn');
  461 | 
  462 |         // Chrome fake camera via launchPersistentContext (requis par Chrome pour --unsafely-treat-insecure-origin-as-secure)
  463 |         const camUserDir = fs.mkdtempSync(path.join(os.tmpdir(), 'epsilon-pw-cam-'));
  464 |         const camCtx = await chromium.launchPersistentContext(camUserDir, {
  465 |             channel: 'chrome',
  466 |             headless: true,
  467 |             baseURL,
  468 |             args: [
  469 |                 '--use-fake-device-for-media-stream',
```