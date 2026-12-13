# Supergiros

This package allows you to obtain the result of the lotteries managed by the SuperGiros Atlántico platform.

> The source page changed from `https://supergirosatlantico.com.co/tabla-resultados/`
> to `https://supergirosatlantico.com.co/apuestas/`. The package was updated
> accordingly and keeps returning the same array structure, so existing
> integrations do not need any change.

## Installation

> Require PHP >= 8.3

``` composer require mlopez/supergiros```

## Using this package

```php
$resultados = (new Supergiros())->call('2022-05-13');
```

Optionally you can filter by lottery name (the same names listed on the site):

```php
$resultados = (new Supergiros())->call('2022-05-13', 'SAMAN');
```

Both calls return an array like this:

```php
[
    [
        'loteria' => 'SAMAN',
        'fecha' => '2022-05-13',
        'resultados' => '0587',
        'serie' => '003',
    ],
    // ...
]
```

If there are no results for the given date, an empty array is returned.

## Contributing

Contributions are what make the open source community such an amazing place to be learn, inspire, and create. Any
contributions you make are greatly appreciated.

1. Fork the Project
2. Create your Feature Branch (git checkout -b feature/AmazingFeature)
3. Commit your Changes (git commit -m 'Add some AmazingFeature')
4. Push to the Branch (git push origin feature/AmazingFeature)
5. Open a Pull Request

## Credits

- [Miguel Lopez Ariza](https://github.com/parrotsoft)
- [Diego Lozano](https://github.com/jferdi24)
## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
