<?php

namespace OAG\Redsys\Model\Ui;
use Magento\Checkout\Model\ConfigProviderInterface;
use OAG\Redsys\Gateway\Config\Redsys as Config;
use Magento\Framework\View\Asset\Repository as AssetRepository;

/**
 * Class RedsysConfigProvider
 * @package OAG\Redsys\Model\Ui
 */
final class RedsysConfigProvider implements ConfigProviderInterface
{
    const CODE = 'oag_redsys';
    const BIZUM_CODE = 'oag_redsys_bizum';

    /**
     * @var Config
     */
    private $config;

    /**
     * @var AssetRepository
     */
    private $assetRepository;

    /**
     * @var string
     */
    private $code;

    /**
     * @var string
     */
    private $icon;

    /**
     * @param Config $config
     * @param AssetRepository $assetRepository
     * @param string $code
     * @param string $icon
     */
    public function __construct(
        Config $config,
        AssetRepository $assetRepository,
        string $code = self::CODE,
        string $icon = 'OAG_Redsys::images/icon_cards.png'
    ) {
        $this->config = $config;
        $this->assetRepository = $assetRepository;
        $this->code = $code;
        $this->icon = $icon;
    }

    /**
     * Retrieve assoc array of checkout configuration
     *
     * @return array
     */
    public function getConfig()
    {
        return [
            'payment' => [
                $this->code => [
                    'isActive' => $this->config->isActive(),
                    'postUrl' => $this->config->getEnvironmentUrl(),
                    'icon' => $this->assetRepository->createAsset($this->icon)->getUrl()
                ]
            ]
        ];
    }
}
