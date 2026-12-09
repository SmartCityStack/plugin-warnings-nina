<?php

namespace SmartCityStack\WarningsNina;

use App\Http\Controllers\ApiResponse;
use App\Models\NinaRegionSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NinaRegions
{
    public function getList(): JsonResponse
    {
        return (new ApiResponse())->toBody('regions', NinaRegionSetting::current()->regions)->responseJson();
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'regions' => 'present|array|list|max:20',
            'regions.*' => 'required|array:ars,name',
            'regions.*.ars' => [
                'required', 'string', 'distinct:strict',
                'regex:/\A(?:(?:0[1-9]|1[0-6])\d(?!00)\d{2}|02000|11000)0{7}\z/',
            ],
            'regions.*.name' => 'required|string|max:255',
        ]);

        $settings = NinaRegionSetting::current();
        $settings->update($data);

        return (new ApiResponse())->toBody('regions', $settings->regions)->responseJson();
    }
}
