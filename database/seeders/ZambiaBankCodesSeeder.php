<?php

namespace Database\Seeders;

use App\Models\Bank;
use App\Models\BankBranch;
use Illuminate\Database\Seeder;

/**
 * Seeds official BOZ Bank Codes, SWIFT / BIC codes, clearing defaults,
 * and known 6-digit branch Sort Codes onto banks & bank_branches.
 */
class ZambiaBankCodesSeeder extends Seeder
{
    public function run(): void
    {
        $bankCodes = [
            'AB Bank' => ['bank_code' => '21', 'swift_code' => 'ABBAZMLU', 'default_sort_code' => null, 'notes' => 'Commercial Bank'],
            'ABSA' => ['bank_code' => '02', 'swift_code' => 'BARCZMLX', 'default_sort_code' => null, 'notes' => 'Commercial Bank'],
            'Access' => ['bank_code' => '11 / 35', 'swift_code' => 'AZAMZMLU', 'default_sort_code' => null, 'notes' => 'Commercial Bank (legacy Atlas Mara / Access)'],
            'BOC' => ['bank_code' => null, 'swift_code' => 'BKCHZMLU', 'default_sort_code' => null, 'notes' => 'Commercial Bank'],
            'Citibank' => ['bank_code' => '03', 'swift_code' => 'CITIZMLU', 'default_sort_code' => null, 'notes' => 'Commercial Bank'],
            'Ecobank' => ['bank_code' => '36', 'swift_code' => 'ECOCZMLU', 'default_sort_code' => null, 'notes' => 'Commercial Bank'],
            'FAB' => ['bank_code' => '34', 'swift_code' => 'FALLZMLU', 'default_sort_code' => null, 'notes' => 'Commercial Bank'],
            'FCB' => ['bank_code' => '28', 'swift_code' => 'FRCGZMLU', 'default_sort_code' => null, 'notes' => 'Commercial Bank'],
            'FNB' => ['bank_code' => '26', 'swift_code' => 'FIRNZMLX', 'default_sort_code' => null, 'notes' => 'Commercial Bank'],
            'Indo-Zambia' => ['bank_code' => '09', 'swift_code' => 'INZAZMLX', 'default_sort_code' => null, 'notes' => 'Commercial Bank'],
            'Stanbic' => ['bank_code' => '04', 'swift_code' => 'SBICZMLX', 'default_sort_code' => null, 'notes' => 'Commercial Bank'],
            'Stanchart' => ['bank_code' => '06', 'swift_code' => 'SCBLZMLX', 'default_sort_code' => null, 'notes' => 'Commercial Bank'],
            'UBA' => ['bank_code' => '37', 'swift_code' => 'UNAFZMLU', 'default_sort_code' => null, 'notes' => 'Commercial Bank'],
            'Zanaco' => ['bank_code' => '01', 'swift_code' => 'ZNCOZMLU', 'default_sort_code' => null, 'notes' => 'Commercial Bank'],
            'ZICB' => ['bank_code' => null, 'swift_code' => 'ZICBZMLU', 'default_sort_code' => null, 'notes' => 'Commercial Bank'],
            'Natsave' => ['bank_code' => '58', 'swift_code' => 'NSCBZML1', 'default_sort_code' => '030007', 'notes' => 'Via Citibank clearing: 030007'],
        ];

        $branchSortCodes = [
            'ABSA' => [
                ['Kafue House', 'Lusaka', '020001'],
                ['Head Office (Elunda)', 'Lusaka', '020002'],
                ['Lusaka Business Centre / Mutaba', 'Lusaka', '020016'],
                ['Longacres & Prestige', 'Lusaka', '020017'],
                ['Manda Hill', 'Lusaka', '020049'],
                ['Livingstone', 'Livingstone', '021012'],
                ['Kitwe Business Centre', 'Kitwe', '020209'],
                ['Ndola Business Centre', 'Ndola', '020125'],
                // Also match existing BOZ branch names directly
                ['Mutaba Branch', 'Lusaka', '020016'],
                ['Longacres Branch', 'Lusaka', '020017'],
                ['Livingstone Branch', 'Livingstone', '021012'],
                ['Kitwe City Square Branch', 'Kitwe', '020209'],
                ['Ndola Buteko Branch', 'Ndola', '020125'],
            ],
            'FNB' => [
                ['Commercial Suite Lusaka', 'Lusaka', '260001'],
                ['Commercial', 'Lusaka', '260001'],
                ['Industrial Branch', 'Lusaka', '260002'],
                ['Industrial', 'Lusaka', '260002'],
                ['Head Office Lusaka', 'Lusaka', '260005'],
                ['Manda Hill', 'Lusaka', '260014'],
                ['Chilenje', 'Lusaka', '260046'],
                ['Kitwe', 'Kitwe', '260212'],
                ['Kitwe Branch', 'Kitwe', '260212'],
                ['Mukuba Mall', 'Kitwe', '260243'],
                ['Mukuba', 'Kitwe', '260243'],
                ['Ndola', 'Ndola', '260103'],
            ],
            'Indo-Zambia' => [
                ['Head Office', 'Lusaka', '090000'],
                ['Lusaka Main', 'Lusaka', '090001'],
                ['Lusaka Main Branch', 'Lusaka', '090001'],
                ['Kamwala', 'Lusaka', '090004'],
                ['Kamwala Branch', 'Lusaka', '090004'],
                ['Livingstone', 'Livingstone', '091010'],
                ['Livingstone Branch', 'Livingstone', '091010'],
                ['Kitwe', 'Kitwe', '090208'],
                ['Kitwe Branch', 'Kitwe', '090208'],
                ['Ndola', 'Ndola', '090107'],
                ['Ndola Main Branch', 'Ndola', '090107'],
            ],
            'Stanbic' => [
                ['Head Office', 'Lusaka', '040000'],
                ['Lusaka Main', 'Lusaka', '040002'],
                ['Lusaka Main Branch', 'Lusaka', '040002'],
                ['Lusaka Industrial', 'Lusaka', '040007'],
                ['Industrial', 'Lusaka', '040007'],
                ['Mulungushi', 'Lusaka', '040015'],
                ['Livingstone', 'Livingstone', '041017'],
                ['Kitwe', 'Kitwe', '040206'],
                ['Ndola Main', 'Ndola', '040103'],
            ],
            'Stanchart' => [
                ['Manda Hill', 'Lusaka', '060030'],
                ['North End', 'Lusaka', '060043'],
                ['Livingstone', 'Livingstone', '061018'],
                ['Kitwe (Zambia Way)', 'Kitwe', '060228'],
                ['Kitwe Branch', 'Kitwe', '060228'],
                ['Ndola (Buteko)', 'Ndola', '060171'],
            ],
            'Zanaco' => [
                ['Head Office', 'Lusaka', '010001'],
                ['Lusaka Business Centre', 'Lusaka', '010003'],
                ['Cairo Road Business Centre', 'Lusaka', '010040'],
                ['Acacia Park', 'Lusaka', '010086'],
                ['Manda Hill', 'Lusaka', '010078'],
                ['Woodlands', 'Lusaka', '010085'],
                ['Woodlands Branch', 'Lusaka', '010085'],
                ['Livingstone Business Centre', 'Livingstone', '011044'],
                ['Kitwe Obote', 'Kitwe', '010245'],
                ['Kitwe Business Centre', 'Kitwe', '010245'],
                ['Ndola Business Centre', 'Ndola', '010142'],
            ],
        ];

        foreach ($bankCodes as $shortName => $meta) {
            $bank = Bank::where('short_name', $shortName)->first();
            if (! $bank) {
                continue;
            }
            $bank->update($meta);

            foreach ($branchSortCodes[$shortName] ?? [] as [$branchName, $town, $sortCode]) {
                $existing = BankBranch::where('bank_id', $bank->id)
                    ->where('name', $branchName)
                    ->first();

                if ($existing) {
                    $existing->update(['sort_code' => $sortCode]);
                } else {
                    BankBranch::create([
                        'bank_id' => $bank->id,
                        'name' => $branchName,
                        'town' => $town,
                        'province' => null,
                        'sort_code' => $sortCode,
                    ]);
                }
            }
        }
    }
}
