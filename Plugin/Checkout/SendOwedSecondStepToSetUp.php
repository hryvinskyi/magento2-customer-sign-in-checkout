<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInCheckout\Plugin\Checkout;

use Hryvinskyi\CustomerSignInFrontend\Model\SecondStepSetUpGateInterface;
use Magento\Checkout\Controller\Index\Index;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Controller\ResultInterface;

/**
 * Sends a signed-in customer who owes the store a second step from the checkout page to Sign-in & Security
 *
 * The checkout page is open to guests and signed-in customers alike and asks the customer session nothing, so the
 * session's own check never reaches it. The page does work before it returns: it initialises the checkout, which
 * resets the checkout session's state and binds the signed-in customer to the quote, clears the session's
 * "cart was updated" flag, regenerates the session id on an insecure request and builds the page. A request refused
 * here never runs the page, so none of that happens. The cart page and every other page keep opening.
 */
class SendOwedSecondStepToSetUp
{
    /**
     * @param SecondStepSetUpGateInterface $gate
     * @param RedirectFactory $redirects
     */
    public function __construct(
        private readonly SecondStepSetUpGateInterface $gate,
        private readonly RedirectFactory $redirects
    ) {
    }

    /**
     * Redirect to Sign-in & Security without running the checkout page when the customer must set up a second step
     *
     * @param Index $subject The checkout page's controller
     * @param callable $proceed
     * @phpstan-param callable(): ResultInterface $proceed
     * @return ResultInterface
     */
    public function aroundExecute(Index $subject, callable $proceed): ResultInterface
    {
        if (!$this->gate->mustSetUpFirst()) {
            return $proceed();
        }

        return $this->redirects->create()->setUrl($this->gate->setUpUrl());
    }
}
