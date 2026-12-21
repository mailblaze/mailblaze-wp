<?php

class MB4WP_API_Exception extends Exception {

  
    /**
    * @var object
    */
    public $response = array();

    /**
    * @var object
    */
    public $request = array();

    /**
    * @var array
    */
    public $response_data = array();

    /**
     * MB4WP_API_Exception constructor.
     *
     * @param string $message
     * @param int $code
     * @param array $request
     * @param array $response
     * @param object $data
     */
    public function __construct( $message, $code, $request = null, $response = null, $data = null ) {
        parent::__construct( $message, $code );

        $this->request = $request;
        $this->response = $response;

        $this->response_data = $data;
    }

    /**
    * Backwards compatibility for direct property access.
    */
    public function __get( $property ) {
        if( in_array( $property, array( 'title', 'detail', 'errors' ) ) ) {
            if( ! empty( $this->response_data ) && isset( $this->response_data->{$property} ) ) {
                return $this->response_data->{$property};
            }

            return '';
        }
    }

    /**
     * Message safe to show to a site admin.
     *
     * Prefers the Mail Blaze JSON `error` field. A bare HTTP reason such as
     * "OK" is not treated as an explanation of a non-JSON body.
     *
     * @return string
     */
    public function get_public_message() {
        $from_body = $this->flatten_error( $this->response_error_value() );
        if( $from_body !== '' ) {
            return $from_body;
        }

        $message = trim( (string) $this->getMessage() );
        if( $message === '' || strcasecmp( $message, 'OK' ) === 0 ) {
            return 'Mail Blaze returned an unreadable response.';
        }

        return $message;
    }

    /**
     * @return mixed
     */
    protected function response_error_value() {
        if( is_object( $this->response_data ) && isset( $this->response_data->error ) ) {
            return $this->response_data->error;
        }

        if( is_array( $this->response_data ) && isset( $this->response_data['error'] ) ) {
            return $this->response_data['error'];
        }

        return null;
    }

    /**
     * @param mixed $error
     *
     * @return string
     */
    protected function flatten_error( $error ) {
        if( is_string( $error ) || is_numeric( $error ) ) {
            return trim( (string) $error );
        }

        if( is_object( $error ) ) {
            $error = (array) $error;
        }

        if( ! is_array( $error ) ) {
            return '';
        }

        $parts = array();
        foreach( $error as $key => $value ) {
            $text = $this->flatten_error( $value );
            if( $text === '' ) {
                continue;
            }
            if( is_string( $key ) && ! is_numeric( $key ) ) {
                $parts[] = $key . ': ' . $text;
            } else {
                $parts[] = $text;
            }
        }

        return trim( implode( ' ', $parts ) );
    }

    /**
     * @return string
     */
    public function __toString() {
        $string = $this->message . '.';

        // add errors from response data returned by MailBlaze
        if( ! empty( $this->response_data ) ) {
            if( ! empty( $this->response_data->title ) && $this->response_data->title !== $this->getMessage() ) {
                $string .= ' ' . $this->response_data->title . '.';
            }

            // add detail message
            if( ! empty( $this->response_data->detail ) ) {
                $string .= ' ' . $this->response_data->detail;
            }

            // add field specific errors
            if( ! empty( $this->response_data->errors ) && isset( $this->response_data->errors[0]->field ) ) {

                // strip off obsolete msg
                $string = str_replace( 'For field-specific details, see the \'errors\' array.', '', $string );

                // generate list of field errors
                $field_errors = array();
                foreach( $this->response_data->errors as $error ) {
                    if( ! empty( $error->field ) ) {
                        $field_errors[] = sprintf( '- %s : %s', $error->field, $error->message );
                    } else {
                        $field_errors[] = sprintf( '- %s', $error->message );
                    }
                }

                $string .= " \n" . join( "\n", $field_errors );
            }
        }

        // Add request data
        if( ! empty( $this->request ) && is_array( $this->request ) ) {
            $string .= "\n" . sprintf( 'Request: %s %s', $this->request['method'], $this->request['url'] );

            if( ! empty( $this->request['body'] ) ) {
                $body = is_array( $this->request['body'] ) ? json_encode( $this->request['body'] ) : $this->request['body'];
                $string .= sprintf( ' - %s', $body );
            }
        }

        // Add response data
        if( ! empty( $this->response ) && is_array( $this->response ) ) {
            $response_code = wp_remote_retrieve_response_code( $this->response );
            $response_message = wp_remote_retrieve_response_message( $this->response );
            $response_body = wp_remote_retrieve_body( $this->response );
            $string .= "\n" . sprintf( 'Response: %d %s - %s', $response_code, $response_message, $response_body );
        }

        return $string;
    }
}
