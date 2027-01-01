<?php

namespace App\Http\Controllers;

use App\Enums\ConsentPurpose;
use App\Enums\RequestType;
use App\Http\Requests\CustomerRequestForm;
use App\Models\Service;
use App\Services\ConsentService;
use App\Services\CustomerRequestService;
use App\Services\StaffNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerRequestController extends Controller
{
    public function contact(): View
    {
        return view('requests.create', [
            'title' => 'Contacto',
            'intro' => 'Escríbenos y te responderemos por correo.',
            'types' => [RequestType::Contact],
            'services' => collect(),
        ]);
    }

    public function quote(): View
    {
        return view('requests.create', [
            'title' => 'Solicitud de cotización',
            'intro' => 'Cuéntanos qué necesita tu institución. Recibirás un número de radicado.',
            'types' => [RequestType::Quote],
            'services' => Service::query()->visible()->get(),
        ]);
    }

    public function pqr(): View
    {
        return view('requests.create', [
            'title' => 'Peticiones, quejas y reclamos',
            'intro' => 'Radica aquí tu PQR o una solicitud para consultar, corregir o retirar tus datos personales.',
            'types' => [RequestType::Petition, RequestType::Complaint, RequestType::Claim, RequestType::PersonalData],
            'services' => collect(),
        ]);
    }

    public function store(CustomerRequestForm $form, CustomerRequestService $requests, ConsentService $consents, StaffNotifier $staff): RedirectResponse
    {
        $consents->grant(ConsentPurpose::Service, $form->validated('email'), 'formulario', $form);

        $customerRequest = $requests->register(
            RequestType::from($form->validated('type')),
            $form->safe()->except(['type', 'accept_policy', 'website']),
            $form->user(),
        );

        $staff->newRequest($customerRequest);

        return redirect()->route('requests.confirmation')->with('request_number', $customerRequest->number);
    }

    public function confirmation(Request $request): View|RedirectResponse
    {
        return $request->session()->has('request_number')
            ? view('requests.confirmation', ['number' => $request->session()->get('request_number')])
            : redirect()->route('contact');
    }
}
