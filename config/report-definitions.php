<?php
// Keep the report rows and supporting forms in one place.
function reportIndicators()
{
    return [
        'opt_0_23' => ['1. OPT', 'OPT', '0–23 months'],
        'opt_24_59' => ['1. OPT', 'OPT', '24–59 months'],
        'vitamin_a' => ['1. OPT', 'Vitamin A supplementation', '1 year old and above'],
        'deworming' => ['1. OPT', 'Deworming', '1 year old and above'],
        'bcg' => ['2. Immunization', 'BCG at birth', '0–11 months'],
        'hepa_b' => ['2. Immunization', 'Hepa B at birth', '0–11 months'],
        'pcv' => ['2. Immunization', 'PCV', ''],
        'penta' => ['2. Immunization', 'Penta 1, 2, 3 (5-in-1 vaccine)', ''],
        'opv' => ['2. Immunization', 'OPV', ''],
        'ipv' => ['2. Immunization', 'IPV', ''],
        'measles' => ['2. Immunization', 'Measles', ''],
        'mmr' => ['2. Immunization', 'MMR', '12–59 months'],
        'immunization_other' => ['2. Immunization', 'Others', ''],
        'risk_20_59' => ['3. Non-communicable diseases', 'Number of risk assessments', '20–59 years old'],
        'risk_60' => ['3. Non-communicable diseases', 'Number of risk assessments', '60 years old and above'],
        'via' => ['3. Non-communicable diseases', 'VIA referral / done', '30–65 years old, female'],
        'family_planning' => ['4. Family planning', 'Family planning', 'Women 10–49 years old'],
        'maternal_ap' => ['5. Maternal health care', 'Antepartum (AP)', 'AP'],
        'maternal_pp' => ['5. Maternal health care', 'Postpartum (PP)', 'PP'],
        'tb_xray' => ['6. TB program', 'Patients referred for X-ray', ''],
        'tb_sputum' => ['6. TB program', 'Patients referred for Xpert / sputum', ''],
        'referrals' => ['7. Referrals', 'Referrals to RHU or hospital', ''],
        'population' => ['8. Sanitation and environment', 'Total population', 'Residents of this purok'],
        'households' => ['8. Sanitation and environment', 'Number of households', 'Households in this purok'],
        'toilets' => ['8. Sanitation and environment', 'Households with water-sealed toilet', 'Households in this purok'],
        'water' => ['8. Sanitation and environment', 'Households with potable water supply', 'Households in this purok'],
        'others' => ['9. Others', 'Other activities', '']
    ];
}

// Match the supporting forms supplied by the health center.
function reportPrograms()
{
    return [
        'immunization' => ['title' => 'Immunization', 'name' => 'Name of infant', 'service' => 'Type of immunization'],
        'blood_pressure' => ['title' => 'Bantay Presyon', 'name' => 'Name of client', 'service' => 'Blood pressure'],
        'family_planning' => ['title' => 'Family planning', 'name' => 'Name of client', 'service' => 'Method used'],
        'maternal' => ['title' => 'Maternal health care', 'name' => 'Name of pregnant / lactating mother', 'service' => 'Service offered'],
        'child' => ['title' => 'Child health care', 'name' => 'Name of client', 'service' => 'Services offered'],
        'referrals' => ['title' => 'Referrals to RHU or hospital', 'name' => 'Name of patient', 'service' => 'Case'],
        'other' => ['title' => 'Other activities', 'name' => 'Client / household', 'service' => 'Activity']
    ];
}
