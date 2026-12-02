<?php

namespace common\widgets;

use Yii;
use yii\base\Widget;
use yii\helpers\Html;

class RecordSearchWidget extends Widget
{
    public $id = 'search-record';
    public $placeholder = 'Search...';
    public $width = 'w-75';
    public $paramName = 'globalSearch';
    public $registerCss = true;

    public function run()
    {
        // Extract model part dynamically from id (e.g., document-naam-search → DocumentNaamSearch)
        $idParts = explode('-', $this->id);
        array_pop($idParts); // Remove 'search' from the end
        $modelPrefix = implode('', array_map('ucfirst', $idParts)) . 'Search';

        $searchParam = $modelPrefix . '[' . $this->paramName . ']';

        // Fetch current value
        $currentValue = Yii::$app->request->get($modelPrefix)[$this->paramName] ?? '';

        // Register CSS if enabled
        if ($this->registerCss) {
            $this->registerCss();
        }

        return '<div class="' . $this->width . '">
            <div class="input-group rounded-search-group" 
                 data-param-name="' . Html::encode($searchParam) . '" 
                 data-search-id="' . $this->id . '"
                 data-model-prefix="' . $modelPrefix . '"
                 >
                 
                <span class="input-group-text border-0 bg-transparent">
                    <i class="fas fa-search" style="width: 17px; height: 17px;"></i>
                </span>
                
                <input type="search" 
                       id="' . $this->id . '" 
                       class="form-control record-search-input border-0 ps-2"
                       placeholder="' . Html::encode($this->placeholder) . '" 
                       value="' . Html::encode($currentValue) . '" 
                       data-param-name="' . Html::encode($searchParam) . '"
                       data-model-prefix="' . $modelPrefix . '">
            </div>
        </div>';
    }

    protected function registerCss()
    {
        $css = <<<CSS
            .rounded-search-group {
                border-radius: 10px !important;
                background: #ffffff;
                border: 1px solid #dee2e6;
                overflow: hidden;
                transition: all 0.3s ease;
                box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
            }

            .rounded-search-group:focus-within {
                border-color: #007bff;
                box-shadow: 0 2px 8px rgba(0, 123, 255, 0.2);
            }

            .rounded-search-group .input-group-text {
                border: none !important;
                background: transparent !important;
                padding-right: 8px;
            }

            .rounded-search-group .form-control {
                border: none !important;
                background: transparent !important;
                box-shadow: none !important;
                padding-left: 0;
            }

            .rounded-search-group .form-control:focus {
                border: none !important;
                background: transparent !important;
                box-shadow: none !important;
            }

            .rounded-search-group:focus-within {
                outline: none;
            }

            .rounded-search-group .input-group-text i {
                color: #6c757d;
            }

            .rounded-search-group:focus-within .input-group-text i {
                color: #007bff;
            }

            .rounded-search-group .form-control::placeholder {
                color: #6c757d;
                opacity: 0.8;
            }

            .rounded-search-group:hover {
                border-color: #adb5bd;
                box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            }
CSS;

        $this->view->registerCss($css);
    }
}
