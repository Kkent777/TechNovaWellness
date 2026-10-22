<?php
/**
 * Routes configuration.
 *
 * In this file, you set up routes to your controllers and their actions.
 * Routes are very important mechanism that allows you to freely connect
 * different URLs to chosen controllers and their actions (functions).
 *
 * It's loaded within the context of `Application::routes()` method which
 * receives a `RouteBuilder` instance `$routes` as method argument.
 *
 * CakePHP(tm) : Rapid Development Framework (https://cakephp.org)
 * Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @copyright     Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 * @link          https://cakephp.org CakePHP(tm) Project
 * @license       https://opensource.org/licenses/mit-license.php MIT License
 */

use Cake\Routing\Route\DashedRoute;
use Cake\Routing\RouteBuilder;

/*
 * This file is loaded in the context of the `Application` class.
 * So you can use `$this` to reference the application class instance
 * if required.
 */
return function (RouteBuilder $routes): void {
    /*
     * The default class to use for all routes
     *
     * The following route classes are supplied with CakePHP and are appropriate
     * to set as the default:
     *
     * - Route
     * - InflectedRoute
     * - DashedRoute
     *
     * If no call is made to `Router::defaultRouteClass()`, the class used is
     * `Route` (`Cake\Routing\Route\Route`)
     *
     * Note that `Route` does not do any inflections on URLs which will result in
     * inconsistently cased URLs when used with `{plugin}`, `{controller}` and
     * `{action}` markers.
     */
    $routes->setRouteClass(DashedRoute::class);

    $routes->scope('/', function (RouteBuilder $builder): void {
        /*
         * Here, we are connecting '/' (base path) to a controller called 'Pages',
         * its action called 'display', and we pass a param to select the view file
         * to use (in this case, templates/Pages/home.php)...
         */
        $builder->connect('/', ['controller' => 'Pages', 'action' => 'display', 'home']);
        $builder->connect('/contact', ['controller' => 'Enquiries', 'action' => 'add'])->setMethods(['GET', 'POST']);
        $builder->connect('/login', ['controller' => 'Customers', 'action' => 'login'])->setMethods(['GET', 'POST']);
        $builder->connect('/register', ['controller' => 'Customers', 'action' => 'register'])->setMethods(['GET', 'POST']);
        $builder->connect('/shipping', ['controller' => 'ShippingAddresses', 'action' => 'index'])->setMethods(['GET', 'POST']);
        $builder->connect('/shipping/add', ['controller' => 'ShippingAddresses', 'action' => 'add'])->setMethods(['GET', 'POST']);
        $builder->connect('/shipping/select', ['controller' => 'ShippingAddresses', 'action' => 'select'])->setMethods(['POST']);
        $builder->connect('/shipping/{id}/edit', ['controller' => 'ShippingAddresses', 'action' => 'edit'])
            ->setPass(['id'])->setPatterns(['id' => '\\d+'])->setMethods(['GET', 'POST']);
        $builder->connect('/shipping/{id}/delete', ['controller' => 'ShippingAddresses', 'action' => 'delete'])
            ->setPass(['id'])->setPatterns(['id' => '\\d+'])->setMethods(['GET', 'POST']);
        $builder->connect('/forgot-password', ['controller' => 'PasswordResets', 'action' => 'request'])->setMethods(['GET', 'POST']);
        $builder->connect('/reset-password/verify', ['controller' => 'PasswordResets', 'action' => 'verify'])->setMethods(['GET', 'POST']);
        $builder->connect('/reset-password', ['controller' => 'PasswordResets', 'action' => 'reset'])->setMethods(['GET', 'POST']);
        $builder->connect('/reset-password/{token}', ['controller' => 'Customers', 'action' => 'resetPassword'])
            ->setPass(['token'])->setPatterns(['token' => '[a-f0-9]{64}'])->setMethods(['GET', 'POST']);
        $builder->connect('/logout', ['controller' => 'Customers', 'action' => 'logout'])->setMethods(['POST']);
        $builder->connect('/products', ['controller' => 'Products', 'action' => 'index'])->setMethods(['GET']);
        $builder->connect('/products/{id}/reviews', ['controller' => 'Products', 'action' => 'reviews'])
            ->setPass(['id'])->setPatterns(['id' => '\\d+'])->setMethods(['GET']);
        $builder->connect('/products/{id}', ['controller' => 'Products', 'action' => 'view'])->setPass(['id'])->setPatterns(['id' => '\\d+'])->setMethods(['GET']);
        $builder->connect('/cart', ['controller' => 'Carts', 'action' => 'index'])->setMethods(['GET']);
        $builder->connect('/cart/add/{productId}', ['controller' => 'Carts', 'action' => 'add'])->setPass(['productId'])->setPatterns(['productId' => '\\d+'])->setMethods(['POST']);
        $builder->connect('/cart/update/{productId}', ['controller' => 'Carts', 'action' => 'update'])->setPass(['productId'])->setPatterns(['productId' => '\\d+'])->setMethods(['POST']);
        $builder->connect('/cart/remove/{productId}', ['controller' => 'Carts', 'action' => 'remove'])->setPass(['productId'])->setPatterns(['productId' => '\\d+'])->setMethods(['POST']);
        $builder->connect('/checkout/review', ['controller' => 'Checkouts', 'action' => 'review'])->setMethods(['GET']);
        $builder->connect('/checkout/{id}/cancel', ['controller' => 'Checkouts', 'action' => 'cancelAttempt'])->setPass(['id'])->setPatterns(['id' => '\\d+'])->setMethods(['POST']);
        $builder->connect('/orders', ['controller' => 'CustomerOrders', 'action' => 'index'])->setMethods(['GET']);
        $builder->connect('/orders/{id}/tracking', ['controller' => 'CustomerOrders', 'action' => 'tracking'])
            ->setPass(['id'])->setPatterns(['id' => '\\d+'])->setMethods(['GET']);
        $builder->connect('/orders/{id}/reviews', ['controller' => 'CustomerOrders', 'action' => 'reviews'])
            ->setPass(['id'])->setPatterns(['id' => '\\d+'])->setMethods(['GET']);
        $builder->connect('/orders/{id}', ['controller' => 'CustomerOrders', 'action' => 'view'])->setPass(['id'])->setPatterns(['id' => '\\d+'])->setMethods(['GET']);
        $builder->connect('/admin/checkouts', ['controller' => 'AdminCheckouts', 'action' => 'index'])->setMethods(['GET']);
        $builder->connect('/admin/checkouts/{id}', ['controller' => 'AdminCheckouts', 'action' => 'view'])
            ->setPatterns(['id' => '\d+'])->setPass(['id'])->setMethods(['GET']);
        $builder->connect('/admin/checkouts/{id}/check', ['controller' => 'AdminCheckouts', 'action' => 'check'])
            ->setPatterns(['id' => '\d+'])->setPass(['id'])->setMethods(['POST']);
        $builder->connect('/admin/checkouts/{id}/cancel', ['controller' => 'AdminCheckouts', 'action' => 'cancel'])
            ->setPatterns(['id' => '\d+'])->setPass(['id'])->setMethods(['POST']);
        $builder->connect('/checkout/start', ['controller' => 'Checkouts', 'action' => 'start'])->setMethods(['POST']);
        $builder->connect('/checkout/return/{requestKey}', ['controller' => 'Checkouts', 'action' => 'paymentReturn'])
            ->setPass(['requestKey'])->setPatterns(['requestKey' => '[a-f0-9-]{36}'])->setMethods(['GET']);
        $builder->connect('/checkout/success', ['controller' => 'Checkouts', 'action' => 'success'])->setMethods(['GET']);
        $builder->connect('/checkout/cancel', ['controller' => 'Checkouts', 'action' => 'cancel'])->setMethods(['GET']);
        $builder->connect('/stripe/webhook', ['controller' => 'Checkouts', 'action' => 'webhook'])->setMethods(['POST']);
        $builder->connect('/admin/login', ['controller' => 'Admins', 'action' => 'login'])->setMethods(['GET', 'POST']);
        $builder->connect('/admin/forgot-password', ['controller' => 'PasswordResets', 'action' => 'request'])->setMethods(['GET', 'POST']);
        $builder->connect('/admin/reset-password/verify', ['controller' => 'PasswordResets', 'action' => 'verify'])->setMethods(['GET', 'POST']);
        $builder->connect('/admin/reset-password', ['controller' => 'PasswordResets', 'action' => 'reset'])->setMethods(['GET', 'POST']);
        $builder->connect('/admin/reset-password/{token}', ['controller' => 'Admins', 'action' => 'resetPassword'])
            ->setPass(['token'])->setPatterns(['token' => '[a-f0-9]{64}'])->setMethods(['GET', 'POST']);
        $builder->connect('/admin/logout', ['controller' => 'Admins', 'action' => 'logout'])->setMethods(['POST']);
        $builder->connect('/admin/products', ['controller' => 'Inventory', 'action' => 'index'])
            ->setMethods(['GET']);
        $builder->connect('/admin/products/add', ['controller' => 'Inventory', 'action' => 'add'])
            ->setMethods(['GET', 'POST']);
        $builder->connect('/admin/products/{id}/edit', ['controller' => 'Inventory', 'action' => 'edit'])
            ->setPass(['id'])->setPatterns(['id' => '\\d+'])
            ->setMethods(['GET', 'POST']);
        $builder->connect('/admin/products/{id}/stock', ['controller' => 'Inventory', 'action' => 'stock'])
            ->setPass(['id'])->setPatterns(['id' => '\\d+'])
            ->setMethods(['GET', 'POST']);
        $builder->connect('/admin/products/{id}/history', ['controller' => 'Inventory', 'action' => 'history'])
            ->setPass(['id'])->setPatterns(['id' => '\\d+'])->setMethods(['GET']);
        $builder->connect('/orders/{orderId}/items/{itemId}/review', ['controller' => 'Reviews', 'action' => 'add'])
            ->setPass(['orderId', 'itemId'])->setPatterns(['orderId' => '\\d+', 'itemId' => '\\d+'])
            ->setMethods(['GET', 'POST']);
        $builder->connect('/admin/reviews', ['controller' => 'AdminReviews', 'action' => 'index'])
            ->setMethods(['GET']);
        $builder->connect('/admin/reviews/{id}/moderate', ['controller' => 'AdminReviews', 'action' => 'moderate'])
            ->setPass(['id'])->setPatterns(['id' => '\\d+'])
            ->setMethods(['POST']);
        $builder->connect('/feedback', ['controller' => 'Feedback', 'action' => 'index'])
            ->setMethods(['GET']);
        $builder->connect('/feedback/add', ['controller' => 'Feedback', 'action' => 'add'])
            ->setMethods(['GET', 'POST']);
        $builder->connect('/feedback/{id}', ['controller' => 'Feedback', 'action' => 'view'])
            ->setPass(['id'])->setPatterns(['id' => '\\d+'])
            ->setMethods(['GET']);
        $builder->connect('/admin/feedback', ['controller' => 'AdminFeedback', 'action' => 'index'])
            ->setMethods(['GET']);
        $builder->connect('/admin/feedback/{id}', ['controller' => 'AdminFeedback', 'action' => 'view'])
            ->setPass(['id'])->setPatterns(['id' => '\\d+'])
            ->setMethods(['GET']);
        $builder->connect('/admin/feedback/{id}/process', ['controller' => 'AdminFeedback', 'action' => 'process'])
            ->setPass(['id'])->setPatterns(['id' => '\\d+'])
            ->setMethods(['POST']);
        $builder->connect('/admin/content', ['controller' => 'SiteContents', 'action' => 'index'])
            ->setMethods(['GET']);
        $builder->connect('/admin/content/group/{group}', ['controller' => 'SiteContents', 'action' => 'group'])
            ->setPass(['group'])->setPatterns(['group' => '[a-z-]+'])->setMethods(['GET']);
        $builder->connect('/admin/content/{key}/history', ['controller' => 'SiteContents', 'action' => 'history'])
            ->setPass(['key'])->setPatterns(['key' => '[a-z_]+'])->setMethods(['GET']);
        $builder->connect('/admin/content/{key}/edit', ['controller' => 'SiteContents', 'action' => 'edit'])
            ->setPass(['key'])->setPatterns(['key' => '[a-z_]+'])
            ->setMethods(['GET', 'POST']);

        $builder->connect('/admin/enquiries', ['controller' => 'Enquiries', 'action' => 'index'])->setMethods(['GET']);
        $builder->connect('/admin/orders/{id}/tracking', ['controller' => 'Orders', 'action' => 'tracking'])
            ->setPass(['id'])->setPatterns(['id' => '\\d+'])->setMethods(['GET', 'POST']);
        $builder->connect('/admin/orders/{id}/notifications/{eventId}/send', ['controller' => 'Orders', 'action' => 'sendNotification'])
            ->setPass(['id', 'eventId'])->setPatterns(['id' => '\d+', 'eventId' => '\d+'])->setMethods(['POST']);
        $builder->connect('/admin/orders', ['controller' => 'Orders', 'action' => 'index'])->setMethods(['GET']);
        $builder->connect('/admin/orders/{id}', ['controller' => 'Orders', 'action' => 'view'])
            ->setPass(['id'])->setPatterns(['id' => '\\d+'])->setMethods(['GET']);
        $builder->connect('/admin/enquiries/{id}', ['controller' => 'Enquiries', 'action' => 'view'])
            ->setPass(['id'])->setPatterns(['id' => '\\d+'])->setMethods(['GET']);
        $builder->connect('/admin/enquiries/{id}/process', ['controller' => 'Enquiries', 'action' => 'process'])
            ->setPass(['id'])->setPatterns(['id' => '\\d+'])->setMethods(['POST']);
        $builder->connect('/admin/enquiries/{id}/delete', ['controller' => 'Enquiries', 'action' => 'delete'])
            ->setPass(['id'])->setPatterns(['id' => '\\d+'])->setMethods(['POST']);

        /*
         * ...and connect the rest of 'Pages' controller's URLs.
         */
        $builder->connect('/pages/*', 'Pages::display');

        /*
         * Connect catchall routes for all controllers.
         *
         * The `fallbacks` method is a shortcut for
         *
         * ```
         * $builder->connect('/{controller}', ['action' => 'index']);
         * $builder->connect('/{controller}/{action}/*', []);
         * ```
         *
         * It is NOT recommended to use fallback routes after your initial prototyping phase!
         * See https://book.cakephp.org/5/en/development/routing.html#fallbacks-method for more information
         */
        // Explicit routes only: avoid exposing controller actions accidentally.
    });

    /*
     * If you need a different set of middleware or none at all,
     * open new scope and define routes there.
     *
     * ```
     * $routes->scope('/api', function (RouteBuilder $builder): void {
     *     // No $builder->applyMiddleware() here.
     *
     *     // Parse specified extensions from URLs
     *     // $builder->setExtensions(['json', 'xml']);
     *
     *     // Connect API actions here.
     * });
     * ```
     */
};
