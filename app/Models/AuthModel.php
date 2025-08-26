<?php
namespace App\Models;

class AuthModel
{
    private $config;
    
    public function __construct($config)
    {
        $this->config = $config;
    }

    /**
     * Autentica un usuario en SugarCRM y devuelve el token de acceso.
     *
     * @return array con los siguientes campos:
     *      - 'access_token'  : string con el token de acceso.
     *      - 'error'         : booleano que indica si hubo un error en la autenticación.
     *      - 'error_message' : string con el mensaje de error en caso de que exista.
     */
    public function authenticate()
    {
        $url = $this->config['sugarcrm_prod'];
        
        $postFields = [
            'grant_type'    => $this->config['grant_type'] ?? 'password',
            'client_id'     => $this->config['client_id'] ?? 'sugar',
            'client_secret' => $this->config['client_secret'] ?? '',
            'username'      => $this->config['username'],
            'password'      => $this->config['password'],
            'platform'      => $this->config['platform'] ?? 'mobile',
        ];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postFields));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $response = curl_exec($ch);
        curl_close($ch);

        $data = json_decode($response, true);

        $filteredData  = [
            'access_token'  => $data['access_token'] ?? null,
            'error'         => $data['error'] ?? null,
            'error_message' => $data['error_message'] ?? null,
        ];

        return $filteredData;
    }
}
