# engine-core

Core of the Engine framework with HTTP and CLI applications, dependency injection, and shared contracts.

Requires PHP 8.4 or later.

From your application directory, add the GitHub repositories and install the package.

```sh
composer config repositories.engine-core vcs https://github.com/ubercool-tech/engine-core.git
composer require ubercool-tech/engine-core:^2.0.1
```

The application entry points are `Engine\Core\App\WebApp` and `Engine\Core\App\ConsoleApp`.

Licensed under the [MIT License](LICENSE).
