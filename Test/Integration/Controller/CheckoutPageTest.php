<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInCheckout\Test\Integration\Controller;

use Hryvinskyi\CustomerSignInFrontend\Test\Integration\Fixture\Container;
use Hryvinskyi\CustomerSignInFrontend\Test\Integration\Fixture\StorefrontTestCase;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Quote\Test\Fixture\AddProductToCart as AddProductToCartFixture;
use Magento\Quote\Test\Fixture\CustomerCart as CustomerCartFixture;
use Magento\Quote\Test\Fixture\GuestCart as GuestCartFixture;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;

/**
 * The checkout page of a store that requires a second sign-in step from the General group, with a product in the cart:
 * - a signed-in customer who owes one is sent to Sign-in & Security, and still opens the cart page;
 * - a guest, who owes nothing, is not sent there.
 */
#[AppArea('frontend')]
#[DbIsolation(true)]
class CheckoutPageTest extends StorefrontTestCase
{
    /**
     * The id of the General customer group the platform installs
     */
    private const GENERAL = 1;

    /**
     * @inheritDoc
     */
    protected function tearDown(): void
    {
        Container::get(CheckoutSession::class)->clearQuote();
        parent::tearDown();
    }

    #[
        Config('customer_sign_in/general/require_second_step', 1, ScopeInterface::SCOPE_WEBSITE, 'base'),
        Config(
            'customer_sign_in/general/require_second_step_groups',
            self::GENERAL,
            ScopeInterface::SCOPE_WEBSITE,
            'base'
        ),
        DataFixture(CustomerFixture::class, ['group_id' => self::GENERAL], 'customer'),
        DataFixture(ProductFixture::class, as: 'product'),
        DataFixture(CustomerCartFixture::class, ['customer_id' => '$customer.id$'], 'cart'),
        DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$'])
    ]
    public function testTheCheckoutPageSendsACustomerWhoOwesASecondStepToSignInAndSecurity(): void
    {
        $this->signInWithTheCart();

        $this->get('checkout/index/index');

        self::assertStringContainsString('customersignin/security', $this->location());
    }

    #[
        Config('customer_sign_in/general/require_second_step', 1, ScopeInterface::SCOPE_WEBSITE, 'base'),
        Config(
            'customer_sign_in/general/require_second_step_groups',
            self::GENERAL,
            ScopeInterface::SCOPE_WEBSITE,
            'base'
        ),
        DataFixture(CustomerFixture::class, ['group_id' => self::GENERAL], 'customer'),
        DataFixture(ProductFixture::class, as: 'product'),
        DataFixture(CustomerCartFixture::class, ['customer_id' => '$customer.id$'], 'cart'),
        DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$'])
    ]
    public function testTheCartPageOpensForACustomerWhoOwesASecondStep(): void
    {
        $this->signInWithTheCart();

        $this->get('checkout/cart/index');

        self::assertSame('checkout_cart_index', $this->httpRequest()->getFullActionName());
        self::assertSame(200, $this->httpResponse()->getHttpResponseCode());
        self::assertSame('', $this->location());
    }

    #[
        Config('customer_sign_in/general/require_second_step', 1, ScopeInterface::SCOPE_WEBSITE, 'base'),
        Config(
            'customer_sign_in/general/require_second_step_groups',
            self::GENERAL,
            ScopeInterface::SCOPE_WEBSITE,
            'base'
        ),
        DataFixture(ProductFixture::class, as: 'product'),
        DataFixture(GuestCartFixture::class, as: 'cart'),
        DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$'])
    ]
    public function testTheCheckoutPageOpensForAGuest(): void
    {
        Container::get(CheckoutSession::class)->setQuoteId(Container::fixtureId('cart'));

        $this->get('checkout/index/index');

        self::assertSame('checkout_index_index', $this->httpRequest()->getFullActionName());
        self::assertStringNotContainsString('customersignin/security', $this->location());
        self::assertSame(200, $this->httpResponse()->getHttpResponseCode());
    }

    /**
     * Sign the fixture customer in with the cart the fixtures filled
     *
     * @return void
     */
    private function signInWithTheCart(): void
    {
        $this->session()->loginById(Container::fixtureId('customer'));
        Container::get(CheckoutSession::class)->setQuoteId(Container::fixtureId('cart'));
    }
}
