<?php

namespace App\Controllers;

use App\Models\ApplicationModel;
use CodeIgniter\Controller;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

abstract class BaseController extends Controller
{
    /** @var CLIRequest|IncomingRequest */
    protected $request;

    protected $helpers = ['cookie', 'date', 'form', 'url', 'menu', 'tiketin'];

    protected $session;
    protected $validation;
    protected ApplicationModel $ApplicationModel;

    /** Data bersama untuk layout dashboard StarterPanel. */
    protected array $data = [];

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->session          = service('session');
        $this->validation       = service('validation');
        $this->ApplicationModel = new ApplicationModel();

        $uri  = service('uri');
        $role = (int) session()->get('role');

        $this->data = [
            'segment'      => $uri->getSegment(1),
            'subsegment'   => $uri->getTotalSegments() > 1 ? $uri->getSegment(2) : '',
            'user'         => session()->get('user_id') ? $this->ApplicationModel->getUser(userID: (int) session()->get('user_id')) : null,
            'MenuCategory' => $this->ApplicationModel->getAccessMenuCategory($role),
        ];
    }

    /** Render view dashboard dengan data layout. */
    protected function panel(string $view, array $data = []): string
    {
        return view($view, array_merge($this->data, $data));
    }

    protected function forbidden(string $message = 'Anda tidak memiliki akses ke data ini.'): ResponseInterface
    {
        return $this->response->setStatusCode(403)->setBody(view('pages/commons/forbidden_page', ['message' => $message]));
    }

    protected function notFound(): never
    {
        throw PageNotFoundException::forPageNotFound();
    }

    protected function currentUserId(): int
    {
        return (int) session()->get('user_id');
    }
}
