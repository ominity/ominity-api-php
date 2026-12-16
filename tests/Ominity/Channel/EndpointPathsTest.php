<?php

declare(strict_types=1);

namespace Tests\Ominity\Channel;

use Ominity\Api\Channel\ChannelClient;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Ominity\TestHelpers\MockHttpAdapter;

/**
 * Every endpoint method sends the method and path of its Channel API route (routes/api/channel.php of the platform
 * and the channel route files of its modules).
 */
final class EndpointPathsTest extends TestCase
{
    private const CART = '0193b7c2-5f1e-7a4d-9c3b-2e8f6a1d4c70';

    /**
     * @return iterable<string, array{\Closure(ChannelClient): mixed, string, string}>
     */
    public static function routes(): iterable
    {
        $c = self::CART;

        // Channel, preview, whoami, GraphQL, tracking
        yield 'channel' => [fn (ChannelClient $x) => $x->channel->get(), 'GET', 'channel'];
        yield 'channel languages' => [fn (ChannelClient $x) => $x->channel->languages(), 'GET', 'channel/languages'];
        yield 'channel currencies' => [fn (ChannelClient $x) => $x->channel->currencies(), 'GET', 'channel/currencies'];
        yield 'channel countries' => [fn (ChannelClient $x) => $x->channel->countries(), 'GET', 'channel/countries'];
        yield 'preview' => [fn (ChannelClient $x) => $x->channel->preview(), 'GET', 'preview'];
        yield 'whoami' => [fn (ChannelClient $x) => $x->whoami(), 'GET', 'whoami'];
        yield 'graphql' => [fn (ChannelClient $x) => $x->graphql->query('{ products { id } }'), 'POST', 'graphql'];
        yield 'tracking event' => [fn (ChannelClient $x) => $x->tracking->sendEvent(['event' => 'page_view']), 'POST', 'tracking/events'];

        // Auth
        yield 'email code' => [fn (ChannelClient $x) => $x->auth->sendEmailCode('a@b.example'), 'POST', 'auth/email-codes'];
        yield 'passkey challenge' => [fn (ChannelClient $x) => $x->auth->passkeyChallenge('https://shop.example.test'), 'POST', 'auth/passkeys/challenge'];
        yield 'sign out' => [fn (ChannelClient $x) => $x->auth->signOut(), 'POST', 'auth/sign-out'];
        yield 'mfa send' => [fn (ChannelClient $x) => $x->auth->sendMfaCode('c', 'mfa', 'sms'), 'POST', 'auth/mfa/send'];
        yield 'sign up' => [fn (ChannelClient $x) => $x->auth->signUp(['email' => 'a@b.example']), 'POST', 'auth/sign-up'];
        yield 'email verification' => [fn (ChannelClient $x) => $x->auth->resendEmailVerification('a@b.example'), 'POST', 'auth/email-verification'];
        yield 'email verification confirm' => [fn (ChannelClient $x) => $x->auth->confirmEmailVerification('a@b.example', '482913'), 'POST', 'auth/email-verification/confirm'];
        yield 'password reset' => [fn (ChannelClient $x) => $x->auth->requestPasswordReset('a@b.example', 'https://shop.example.test/reset'), 'POST', 'auth/password-reset'];
        yield 'password reset confirm' => [fn (ChannelClient $x) => $x->auth->confirmPasswordReset('t', 'new', 'uid'), 'POST', 'auth/password-reset/confirm'];
        yield 'social providers' => [fn (ChannelClient $x) => $x->auth->socialProviders(), 'GET', 'auth/social-providers'];
        yield 'invitation' => [fn (ChannelClient $x) => $x->auth->invitation('inv_1'), 'GET', 'auth/invitations/inv_1'];

        // Account
        yield 'account' => [fn (ChannelClient $x) => $x->account->get(), 'GET', 'account'];
        yield 'account update' => [fn (ChannelClient $x) => $x->account->update(['firstName' => 'J']), 'PATCH', 'account'];
        yield 'account customers' => [fn (ChannelClient $x) => $x->account->customers(), 'GET', 'account/customers'];
        yield 'account create customer' => [fn (ChannelClient $x) => $x->account->createCustomer(['type' => 'business', 'name' => 'N']), 'POST', 'account/customers'];
        yield 'contact preferences' => [fn (ChannelClient $x) => $x->account->contactPreferences(), 'GET', 'account/contact-preferences'];
        yield 'contact preferences update' => [fn (ChannelClient $x) => $x->account->updateContactPreferences([]), 'PUT', 'account/contact-preferences'];
        yield 'password' => [fn (ChannelClient $x) => $x->account->changePassword('a', 'b'), 'PATCH', 'account/password'];
        yield 'phone verification' => [fn (ChannelClient $x) => $x->account->sendPhoneVerification(), 'POST', 'account/phone/verification'];
        yield 'phone verify' => [fn (ChannelClient $x) => $x->account->verifyPhone('123456'), 'POST', 'account/phone/verify'];
        yield 'sign-ins' => [fn (ChannelClient $x) => $x->account->signIns(), 'GET', 'account/sign-ins'];
        yield 'accept invitation' => [fn (ChannelClient $x) => $x->account->acceptInvitation('inv_1'), 'POST', 'account/invitations/inv_1/accept'];
        yield 'passkeys' => [fn (ChannelClient $x) => $x->account->passkeys->list(), 'GET', 'account/passkeys'];
        yield 'passkeys challenge' => [fn (ChannelClient $x) => $x->account->passkeys->challenge('https://shop.example.test'), 'POST', 'account/passkeys/challenge'];
        yield 'passkeys create' => [fn (ChannelClient $x) => $x->account->passkeys->create('ch-1', ['id' => 'cred']), 'POST', 'account/passkeys'];
        yield 'passkeys rename' => [fn (ChannelClient $x) => $x->account->passkeys->rename(5, 'Laptop'), 'PATCH', 'account/passkeys/5'];
        yield 'passkeys delete' => [fn (ChannelClient $x) => $x->account->passkeys->delete(5), 'DELETE', 'account/passkeys/5'];
        yield 'mfa methods' => [fn (ChannelClient $x) => $x->account->mfa->list(), 'GET', 'account/mfa-methods'];
        yield 'mfa enable' => [fn (ChannelClient $x) => $x->account->mfa->enable('authenticator'), 'POST', 'account/mfa-methods/authenticator'];
        yield 'mfa confirm' => [fn (ChannelClient $x) => $x->account->mfa->confirm('authenticator', '123456'), 'POST', 'account/mfa-methods/authenticator/confirm'];
        yield 'mfa disable' => [fn (ChannelClient $x) => $x->account->mfa->disable('authenticator'), 'DELETE', 'account/mfa-methods/authenticator'];
        yield 'recovery codes' => [fn (ChannelClient $x) => $x->account->mfa->recoveryCodes(), 'GET', 'account/recovery-codes'];
        yield 'recovery codes regenerate' => [fn (ChannelClient $x) => $x->account->mfa->regenerateRecoveryCodes(), 'POST', 'account/recovery-codes'];

        // Catalogue
        yield 'products' => [fn (ChannelClient $x) => $x->commerce->products->list(), 'GET', 'commerce/products'];
        yield 'product' => [fn (ChannelClient $x) => $x->commerce->products->get(12), 'GET', 'commerce/products/12'];
        yield 'product offers' => [fn (ChannelClient $x) => $x->commerce->products->offers(12), 'GET', 'commerce/products/12/offers'];
        yield 'product offer' => [fn (ChannelClient $x) => $x->commerce->products->offer(12, 3), 'GET', 'commerce/products/12/offers/3'];
        yield 'categories' => [fn (ChannelClient $x) => $x->commerce->categories->list(), 'GET', 'commerce/categories'];
        yield 'category' => [fn (ChannelClient $x) => $x->commerce->categories->get(2), 'GET', 'commerce/categories/2'];
        yield 'product groups' => [fn (ChannelClient $x) => $x->commerce->productGroups->list(), 'GET', 'commerce/product-groups'];
        yield 'product group' => [fn (ChannelClient $x) => $x->commerce->productGroups->get(2), 'GET', 'commerce/product-groups/2'];
        yield 'reviews' => [fn (ChannelClient $x) => $x->commerce->reviews->list(), 'GET', 'commerce/reviews'];
        yield 'review' => [fn (ChannelClient $x) => $x->commerce->reviews->get(8), 'GET', 'commerce/reviews/8'];
        yield 'vat number' => [fn (ChannelClient $x) => $x->commerce->vatNumbers->validate('be 0123.456.749'), 'GET', 'commerce/vat-numbers/BE0123456749'];

        // Cart, checkout, payment
        yield 'cart create' => [fn (ChannelClient $x) => $x->commerce->carts->create(['country' => 'BE']), 'POST', 'commerce/carts'];
        yield 'cart' => [fn (ChannelClient $x) => $x->commerce->carts->get($c), 'GET', "commerce/carts/{$c}"];
        yield 'cart update' => [fn (ChannelClient $x) => $x->commerce->carts->update($c, []), 'PATCH', "commerce/carts/{$c}"];
        yield 'cart item add' => [fn (ChannelClient $x) => $x->commerce->carts->addItem($c, ['productId' => 1]), 'POST', "commerce/carts/{$c}/items"];
        yield 'cart item update' => [fn (ChannelClient $x) => $x->commerce->carts->updateItem($c, 4, ['quantity' => 2]), 'PATCH', "commerce/carts/{$c}/items/4"];
        yield 'cart item remove' => [fn (ChannelClient $x) => $x->commerce->carts->removeItem($c, 4), 'DELETE', "commerce/carts/{$c}/items/4"];
        yield 'cart shipping methods' => [fn (ChannelClient $x) => $x->commerce->carts->shippingMethods($c), 'GET', "commerce/carts/{$c}/shipping-methods"];
        yield 'checkout' => [fn (ChannelClient $x) => $x->commerce->carts->checkout($c), 'POST', "commerce/carts/{$c}/checkout"];
        yield 'payment methods' => [fn (ChannelClient $x) => $x->commerce->paymentMethods->list(), 'GET', 'commerce/payment-methods'];
        yield 'payment method issuers' => [fn (ChannelClient $x) => $x->commerce->paymentMethods->issuers(3), 'GET', 'commerce/payment-methods/3/issuers'];
        yield 'order' => [fn (ChannelClient $x) => $x->commerce->orders->get(501), 'GET', 'commerce/orders/501'];
        yield 'order pay' => [fn (ChannelClient $x) => $x->commerce->orders->createPayment(501, 3, 'https://shop.example.test'), 'POST', 'commerce/orders/501/payments'];
        yield 'order payments' => [fn (ChannelClient $x) => $x->commerce->orders->payments(501), 'GET', 'commerce/orders/501/payments'];
        yield 'order payment' => [fn (ChannelClient $x) => $x->commerce->orders->payment(501, 'tr_1'), 'GET', 'commerce/orders/501/payments/tr_1'];
        yield 'order cancel' => [fn (ChannelClient $x) => $x->commerce->orders->cancel(501), 'POST', 'commerce/orders/501/cancellation'];

        // Customers, invoices
        yield 'customer' => [fn (ChannelClient $x) => $x->commerce->customers->get(4), 'GET', 'commerce/customers/4'];
        yield 'customer update' => [fn (ChannelClient $x) => $x->commerce->customers->update(4, []), 'PATCH', 'commerce/customers/4'];
        yield 'customer orders' => [fn (ChannelClient $x) => $x->commerce->customers->orders(4), 'GET', 'commerce/customers/4/orders'];
        yield 'customer invoices' => [fn (ChannelClient $x) => $x->commerce->customers->invoices(4), 'GET', 'commerce/customers/4/invoices'];
        yield 'customer settings' => [fn (ChannelClient $x) => $x->commerce->customers->settings(4), 'GET', 'commerce/customers/4/settings'];
        yield 'customer settings update' => [fn (ChannelClient $x) => $x->commerce->customers->updateSettings(4, []), 'PATCH', 'commerce/customers/4/settings'];
        yield 'customer groups' => [fn (ChannelClient $x) => $x->commerce->customers->groups(4), 'GET', 'commerce/customers/4/groups'];
        yield 'customer roles' => [fn (ChannelClient $x) => $x->commerce->customers->roles(4), 'GET', 'commerce/customers/4/roles'];
        yield 'customer permissions' => [fn (ChannelClient $x) => $x->commerce->customers->permissions(), 'GET', 'commerce/customer-permissions'];
        yield 'addresses' => [fn (ChannelClient $x) => $x->commerce->customers->addresses->list(4), 'GET', 'commerce/customers/4/addresses'];
        yield 'address' => [fn (ChannelClient $x) => $x->commerce->customers->addresses->get(4, 9), 'GET', 'commerce/customers/4/addresses/9'];
        yield 'address create' => [fn (ChannelClient $x) => $x->commerce->customers->addresses->create(4, []), 'POST', 'commerce/customers/4/addresses'];
        yield 'address update' => [fn (ChannelClient $x) => $x->commerce->customers->addresses->update(4, 9, []), 'PATCH', 'commerce/customers/4/addresses/9'];
        yield 'address delete' => [fn (ChannelClient $x) => $x->commerce->customers->addresses->delete(4, 9), 'DELETE', 'commerce/customers/4/addresses/9'];
        yield 'members' => [fn (ChannelClient $x) => $x->commerce->customers->users->list(4), 'GET', 'commerce/customers/4/users'];
        yield 'member update' => [fn (ChannelClient $x) => $x->commerce->customers->users->update(4, 7, 2), 'PATCH', 'commerce/customers/4/users/7'];
        yield 'member remove' => [fn (ChannelClient $x) => $x->commerce->customers->users->remove(4, 7), 'DELETE', 'commerce/customers/4/users/7'];
        yield 'invitations' => [fn (ChannelClient $x) => $x->commerce->customers->invitations->list(4), 'GET', 'commerce/customers/4/invitations'];
        yield 'invitation create' => [fn (ChannelClient $x) => $x->commerce->customers->invitations->create(4, 'a@b.example', 2, 'https://shop.example.test/invitations/{token}'), 'POST', 'commerce/customers/4/invitations'];
        yield 'invitation revoke' => [fn (ChannelClient $x) => $x->commerce->customers->invitations->revoke(4, 6), 'DELETE', 'commerce/customers/4/invitations/6'];
        yield 'mandates' => [fn (ChannelClient $x) => $x->commerce->customers->mandates->list(4), 'GET', 'commerce/customers/4/mandates'];
        yield 'mandate' => [fn (ChannelClient $x) => $x->commerce->customers->mandates->get(4, 'mdt_1'), 'GET', 'commerce/customers/4/mandates/mdt_1'];
        yield 'mandate revoke' => [fn (ChannelClient $x) => $x->commerce->customers->mandates->revoke(4, 'mdt_1'), 'DELETE', 'commerce/customers/4/mandates/mdt_1'];
        yield 'customer payments' => [fn (ChannelClient $x) => $x->commerce->customers->payments->list(4), 'GET', 'commerce/customers/4/payments'];
        yield 'customer payment' => [fn (ChannelClient $x) => $x->commerce->customers->payments->get(4, 'tr_1'), 'GET', 'commerce/customers/4/payments/tr_1'];
        yield 'invoice' => [fn (ChannelClient $x) => $x->commerce->invoices->get(31), 'GET', 'commerce/invoices/31'];

        // Billing
        yield 'billing account' => [fn (ChannelClient $x) => $x->commerce->customers->billing->account(4), 'GET', 'commerce/customers/4/billing-account'];
        yield 'billing link' => [fn (ChannelClient $x) => $x->commerce->customers->billing->link(4), 'GET', 'commerce/customers/4/billing-link'];
        yield 'billing link request' => [fn (ChannelClient $x) => $x->commerce->customers->billing->requestLink(4, ['payer_email' => 'finance@northwind.example']), 'POST', 'commerce/customers/4/billing-link'];
        yield 'billing link remove' => [fn (ChannelClient $x) => $x->commerce->customers->billing->removeLink(4), 'DELETE', 'commerce/customers/4/billing-link'];
        yield 'billing link accept' => [fn (ChannelClient $x) => $x->commerce->customers->billing->acceptLinkInvitation(4, 2), 'POST', 'commerce/customers/4/billing-link/invitations/2/accept'];
        yield 'billing link decline' => [fn (ChannelClient $x) => $x->commerce->customers->billing->declineLinkInvitation(4, 2), 'POST', 'commerce/customers/4/billing-link/invitations/2/decline'];
        yield 'billing clients' => [fn (ChannelClient $x) => $x->commerce->customers->billing->clients(4), 'GET', 'commerce/customers/4/billing-clients'];
        yield 'billing client add' => [fn (ChannelClient $x) => $x->commerce->customers->billing->addClient(4, []), 'POST', 'commerce/customers/4/billing-clients'];
        yield 'billing client' => [fn (ChannelClient $x) => $x->commerce->customers->billing->client(4, 2), 'GET', 'commerce/customers/4/billing-clients/2'];
        yield 'billing client update' => [fn (ChannelClient $x) => $x->commerce->customers->billing->updateClient(4, 2, 'everything'), 'PATCH', 'commerce/customers/4/billing-clients/2'];
        yield 'billing client remove' => [fn (ChannelClient $x) => $x->commerce->customers->billing->removeClient(4, 2), 'DELETE', 'commerce/customers/4/billing-clients/2'];
        yield 'billing client accept' => [fn (ChannelClient $x) => $x->commerce->customers->billing->acceptClient(4, 2), 'POST', 'commerce/customers/4/billing-clients/2/accept'];
        yield 'billing client decline' => [fn (ChannelClient $x) => $x->commerce->customers->billing->declineClient(4, 2), 'POST', 'commerce/customers/4/billing-clients/2/decline'];

        // CMS
        yield 'pages' => [fn (ChannelClient $x) => $x->cms->pages->list(), 'GET', 'cms/pages'];
        yield 'page' => [fn (ChannelClient $x) => $x->cms->pages->get(3), 'GET', 'cms/pages/3'];
        yield 'menus' => [fn (ChannelClient $x) => $x->cms->menus->list(), 'GET', 'cms/menus'];
        yield 'menu' => [fn (ChannelClient $x) => $x->cms->menus->get('main'), 'GET', 'cms/menus/main'];
        yield 'menu by identifier' => [fn (ChannelClient $x) => $x->cms->menus->findByIdentifier('header'), 'GET', 'cms/menus?limit=1&filter%5Bidentifier%5D%5Beq%5D=header'];
        yield 'layout' => [fn (ChannelClient $x) => $x->cms->layouts->get(1), 'GET', 'cms/layouts/1'];
        yield 'content' => [fn (ChannelClient $x) => $x->cms->content->list('faq'), 'GET', 'cms/content/faq'];
        yield 'content entry' => [fn (ChannelClient $x) => $x->cms->content->get('faq', 'e-1'), 'GET', 'cms/content/faq/e-1'];
        yield 'routes' => [fn (ChannelClient $x) => $x->cms->routes->list(), 'GET', 'cms/routes'];
        yield 'route resolve' => [fn (ChannelClient $x) => $x->cms->routes->resolve('/nl/over ons'), 'GET', 'cms/routes/resolve?path=%2Fnl%2Fover%20ons'];

        // Modules
        yield 'blog posts' => [fn (ChannelClient $x) => $x->blog->posts->list(), 'GET', 'extensions/blog/posts'];
        yield 'blog post' => [fn (ChannelClient $x) => $x->blog->posts->get(1), 'GET', 'extensions/blog/posts/1'];
        yield 'blog categories' => [fn (ChannelClient $x) => $x->blog->categories->list(), 'GET', 'extensions/blog/categories'];
        yield 'blog tag' => [fn (ChannelClient $x) => $x->blog->tags->get(2), 'GET', 'extensions/blog/tags/2'];
        yield 'kb articles' => [fn (ChannelClient $x) => $x->knowledgebase->articles->list(), 'GET', 'extensions/knowledgebase/articles'];
        yield 'kb article' => [fn (ChannelClient $x) => $x->knowledgebase->articles->get(5), 'GET', 'extensions/knowledgebase/articles/5'];
        yield 'kb feedback' => [fn (ChannelClient $x) => $x->knowledgebase->sendFeedback(5, ['type' => 'helpful']), 'POST', 'extensions/knowledgebase/articles/5/feedbacks'];
        yield 'kb passages' => [fn (ChannelClient $x) => $x->knowledgebase->passages('How do I return?'), 'GET', 'extensions/knowledgebase/passages?question=How%20do%20I%20return%3F'];
        yield 'kb categories' => [fn (ChannelClient $x) => $x->knowledgebase->categories->get(1), 'GET', 'extensions/knowledgebase/categories/1'];
        yield 'kb tags' => [fn (ChannelClient $x) => $x->knowledgebase->tags->list(), 'GET', 'extensions/knowledgebase/tags'];
        yield 'booking events' => [fn (ChannelClient $x) => $x->bookings->events->list(), 'GET', 'extensions/bookings/events'];
        yield 'booking event' => [fn (ChannelClient $x) => $x->bookings->events->get(2), 'GET', 'extensions/bookings/events/2'];
        yield 'booking occurrences' => [fn (ChannelClient $x) => $x->bookings->occurrences(2), 'GET', 'extensions/bookings/events/2/occurrences'];
        yield 'booking occurrence' => [fn (ChannelClient $x) => $x->bookings->occurrence(2, 9), 'GET', 'extensions/bookings/events/2/occurrences/9'];
        yield 'booking locations' => [fn (ChannelClient $x) => $x->bookings->locations->list(), 'GET', 'extensions/bookings/locations'];
        yield 'form' => [fn (ChannelClient $x) => $x->forms->get(3, ['include' => 'fields']), 'GET', 'extensions/forms/3?include=fields'];
        yield 'form submit' => [fn (ChannelClient $x) => $x->forms->submit(3, ['name' => 'Jamie']), 'POST', 'extensions/forms/3/submissions'];
        yield 'form upload' => [fn (ChannelClient $x) => $x->forms->createUpload(3, 'cv', 'cv.pdf', 'application/pdf', 1024), 'POST', 'extensions/forms/3/uploads'];
        yield 'subscriptions' => [fn (ChannelClient $x) => $x->subscriptions->list(4), 'GET', 'extensions/subscriptions/customers/4'];
        yield 'subscription' => [fn (ChannelClient $x) => $x->subscriptions->get(4, 8), 'GET', 'extensions/subscriptions/customers/4/8'];
        yield 'subscription cancel' => [fn (ChannelClient $x) => $x->subscriptions->cancel(4, 8), 'POST', 'extensions/subscriptions/customers/4/8/cancellation'];
        yield 'subscription cancel revoke' => [fn (ChannelClient $x) => $x->subscriptions->revokeCancellation(4, 8), 'DELETE', 'extensions/subscriptions/customers/4/8/cancellation'];
        yield 'subscription options' => [fn (ChannelClient $x) => $x->subscriptions->changeOptions(4, 8), 'GET', 'extensions/subscriptions/customers/4/8/options'];
        yield 'subscription quote' => [fn (ChannelClient $x) => $x->subscriptions->quoteChange(4, 8, []), 'POST', 'extensions/subscriptions/customers/4/8/changes/quote'];
        yield 'subscription change' => [fn (ChannelClient $x) => $x->subscriptions->createChange(4, 8, []), 'POST', 'extensions/subscriptions/customers/4/8/changes'];
        yield 'subscription change cancel' => [fn (ChannelClient $x) => $x->subscriptions->cancelChange(4, 8, 1), 'DELETE', 'extensions/subscriptions/customers/4/8/changes/1'];
        yield 'affiliate' => [fn (ChannelClient $x) => $x->affiliates->affiliate(4), 'GET', 'extensions/affiliates/customers/4/affiliate'];
        yield 'affiliate set' => [fn (ChannelClient $x) => $x->affiliates->setAffiliate(4, 'A1'), 'POST', 'extensions/affiliates/customers/4/affiliate'];
        yield 'affiliate remove' => [fn (ChannelClient $x) => $x->affiliates->removeAffiliate(4), 'DELETE', 'extensions/affiliates/customers/4/affiliate'];
        yield 'affiliate lookup' => [fn (ChannelClient $x) => $x->affiliates->lookup(4, 'A1'), 'GET', 'extensions/affiliates/customers/4/affiliate/lookup?code=A1'];
        yield 'affiliate invitations' => [fn (ChannelClient $x) => $x->affiliates->invitations(4), 'GET', 'extensions/affiliates/customers/4/affiliate/invitations'];
        yield 'affiliate invitation accept' => [fn (ChannelClient $x) => $x->affiliates->acceptInvitation(4, 3), 'POST', 'extensions/affiliates/customers/4/affiliate/invitations/3/accept'];
        yield 'affiliate invitation decline' => [fn (ChannelClient $x) => $x->affiliates->declineInvitation(4, 3), 'POST', 'extensions/affiliates/customers/4/affiliate/invitations/3/decline'];
        yield 'affiliate settlement' => [fn (ChannelClient $x) => $x->affiliates->settlement(4), 'GET', 'extensions/affiliates/customers/4/affiliate-settlement'];
        yield 'affiliate settlement update' => [fn (ChannelClient $x) => $x->affiliates->updateSettlement(4, 'credit'), 'PUT', 'extensions/affiliates/customers/4/affiliate-settlement'];
        yield 'affiliate clients' => [fn (ChannelClient $x) => $x->affiliates->clients(4), 'GET', 'extensions/affiliates/customers/4/affiliate-clients'];
        yield 'affiliate client add' => [fn (ChannelClient $x) => $x->affiliates->addClient(4, []), 'POST', 'extensions/affiliates/customers/4/affiliate-clients'];
        yield 'affiliate client account' => [fn (ChannelClient $x) => $x->affiliates->createClientAccount(4, []), 'POST', 'extensions/affiliates/customers/4/affiliate-clients/accounts'];
        yield 'affiliate client owner' => [fn (ChannelClient $x) => $x->affiliates->inviteClientOwner(4, 5), 'POST', 'extensions/affiliates/customers/4/affiliate-clients/accounts/5/owner-invitation'];
        yield 'affiliate client' => [fn (ChannelClient $x) => $x->affiliates->client(4, 6), 'GET', 'extensions/affiliates/customers/4/affiliate-clients/6'];
        yield 'affiliate client remove' => [fn (ChannelClient $x) => $x->affiliates->removeClient(4, 6), 'DELETE', 'extensions/affiliates/customers/4/affiliate-clients/6'];
        yield 'affiliate client billing' => [fn (ChannelClient $x) => $x->affiliates->updateClientBilling(4, 6, 'everything'), 'PUT', 'extensions/affiliates/customers/4/affiliate-clients/6/billing'];
        yield 'partner' => [fn (ChannelClient $x) => $x->partners->partner(4), 'GET', 'extensions/partners/customers/4/partner'];
        yield 'partner create' => [fn (ChannelClient $x) => $x->partners->becomePartner(4), 'POST', 'extensions/partners/customers/4/partner'];
        yield 'partner grants' => [fn (ChannelClient $x) => $x->partners->partnerAccessGrants(4), 'GET', 'extensions/partners/customers/4/partner/access-grants'];
        yield 'partner request access' => [fn (ChannelClient $x) => $x->partners->requestAccess(4, []), 'POST', 'extensions/partners/customers/4/partner/access-grants'];
        yield 'partner grant' => [fn (ChannelClient $x) => $x->partners->partnerAccessGrant(4, 2), 'GET', 'extensions/partners/customers/4/partner/access-grants/2'];
        yield 'partner assignments' => [fn (ChannelClient $x) => $x->partners->updateAssignments(4, 2, []), 'PUT', 'extensions/partners/customers/4/partner/access-grants/2/assignments'];
        yield 'partner release' => [fn (ChannelClient $x) => $x->partners->releaseAccessGrant(4, 2), 'DELETE', 'extensions/partners/customers/4/partner/access-grants/2'];
        yield 'partner client' => [fn (ChannelClient $x) => $x->partners->createClient(4, []), 'POST', 'extensions/partners/customers/4/partner/clients'];
        yield 'partner client owner' => [fn (ChannelClient $x) => $x->partners->inviteClientOwner(4, 5), 'POST', 'extensions/partners/customers/4/partner/clients/5/owner-invitation'];
        yield 'access grants' => [fn (ChannelClient $x) => $x->partners->accessGrants(4), 'GET', 'extensions/partners/customers/4/access-grants'];
        yield 'access grant create' => [fn (ChannelClient $x) => $x->partners->grantAccess(4, []), 'POST', 'extensions/partners/customers/4/access-grants'];
        yield 'partner lookup' => [fn (ChannelClient $x) => $x->partners->lookupPartner(4, 'P'), 'GET', 'extensions/partners/customers/4/access-grants/partner-lookup?code=P'];
        yield 'access grant' => [fn (ChannelClient $x) => $x->partners->accessGrant(4, 2), 'GET', 'extensions/partners/customers/4/access-grants/2'];
        yield 'access grant approve' => [fn (ChannelClient $x) => $x->partners->approveAccessGrant(4, 2), 'POST', 'extensions/partners/customers/4/access-grants/2/approve'];
        yield 'access grant decline' => [fn (ChannelClient $x) => $x->partners->declineAccessGrant(4, 2), 'POST', 'extensions/partners/customers/4/access-grants/2/decline'];
        yield 'access grant narrow' => [fn (ChannelClient $x) => $x->partners->narrowAccessGrant(4, 2, []), 'POST', 'extensions/partners/customers/4/access-grants/2/narrow'];
        yield 'access grant revoke' => [fn (ChannelClient $x) => $x->partners->revokeAccessGrant(4, 2), 'DELETE', 'extensions/partners/customers/4/access-grants/2'];
        yield 'access request policy' => [fn (ChannelClient $x) => $x->partners->accessRequestPolicy(4), 'GET', 'extensions/partners/customers/4/access-request-policy'];
        yield 'access request policy update' => [fn (ChannelClient $x) => $x->partners->updateAccessRequestPolicy(4, 'nobody'), 'PUT', 'extensions/partners/customers/4/access-request-policy'];

        // Any module
        yield 'module get' => [fn (ChannelClient $x) => $x->module('loyalty')->get('customers/4/balance'), 'GET', 'loyalty/customers/4/balance'];
        yield 'module list' => [fn (ChannelClient $x) => $x->module('loyalty')->list('rewards', ['limit' => 5]), 'GET', 'loyalty/rewards?limit=5'];
        yield 'module post' => [fn (ChannelClient $x) => $x->module('loyalty')->post('/redemptions/', []), 'POST', 'loyalty/redemptions'];
    }

    #[DataProvider('routes')]
    public function testRoute(\Closure $call, string $method, string $path): void
    {
        $http = new MockHttpAdapter(MockHttpAdapter::json(['access_token' => 'a', '_embedded' => ['items' => []], 'count' => 0]));
        $channel = new ChannelClient('https://shop.example.test', 'pk_a', 'user-token', $http);

        $call($channel);

        $this->assertCount(1, $http->requests);
        $this->assertSame($method, $http->last()['method']);
        $this->assertSame($path, $http->lastPath());
    }

    public function testAnEmptyIdentifierIsRefused(): void
    {
        $channel = new ChannelClient('https://shop.example.test', 'pk_a', null, new MockHttpAdapter());

        $this->expectException(\InvalidArgumentException::class);

        $channel->commerce->carts->get('');
    }

    public function testIdentifiersAreEncoded(): void
    {
        $http = new MockHttpAdapter();
        $channel = new ChannelClient('https://shop.example.test', 'pk_a', null, $http);

        $channel->cms->menus->get('../admin');

        $this->assertSame('cms/menus/..%2Fadmin', $http->lastPath());
    }

    public function testAnInvalidModuleAliasIsRefused(): void
    {
        $channel = new ChannelClient('https://shop.example.test', 'pk_a', null, new MockHttpAdapter());

        $this->expectException(\InvalidArgumentException::class);

        $channel->module('../commerce');
    }
}
