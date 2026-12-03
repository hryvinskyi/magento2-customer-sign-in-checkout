# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2026-12-02

### Added
- The checkout page sends a signed-in customer who owes the second sign-in step the store requires to
  **Sign-in & Security** without running the page (`around` plugin on
  `Magento\Checkout\Controller\Index\Index::execute`, storefront area), through
  `Hryvinskyi\CustomerSignInFrontend\Model\SecondStepSetUpGateInterface`. The cart page and guests are not affected.
