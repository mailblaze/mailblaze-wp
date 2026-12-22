<?php

/**
 * Class MB4WP_Admin_Subscribers
 *
 * WP Admin Mail Blaze → Subscribers screen.
 *
 * @ignore
 * @access private
 */
class MB4WP_Admin_Subscribers {

	const NONCE_ACTION = 'mb4wp_admin_subscribers';
	const PAGE_SLUG = 'subscribers';

	/**
	 * @var MB4WP_Admin_Messages
	 */
	protected $messages;

	/**
	 * @var MB4WP_MailBlaze
	 */
	protected $mailblaze;

	/**
	 * @var MB4WP_Admin_Tools
	 */
	protected $tools;

	/**
	 * In-request lock so a double submit is ignored.
	 *
	 * @var array
	 */
	protected $action_locks = array();

	/**
	 * Last search payload for the view / tests.
	 *
	 * @var array
	 */
	public $last_search = array();

	/**
	 * Last admin redirect, including during tests where the redirect does not exit.
	 *
	 * @var string
	 */
	public $last_redirect_url = '';

	/**
	 * @param MB4WP_Admin_Messages $messages
	 * @param MB4WP_MailBlaze      $mailblaze
	 * @param MB4WP_Admin_Tools    $tools
	 */
	public function __construct( MB4WP_Admin_Messages $messages, MB4WP_MailBlaze $mailblaze, MB4WP_Admin_Tools $tools ) {
		$this->messages = $messages;
		$this->mailblaze = $mailblaze;
		$this->tools = $tools;
	}

	/**
	 * Add hooks
	 */
	public function add_hooks() {
		add_filter( 'mb4wp_admin_menu_items', array( $this, 'add_menu_item' ), 6 );
		add_action( 'admin_init', array( $this, 'handle_request' ) );
		add_action( 'mb4wp_admin_enqueue_assets', array( $this, 'enqueue_assets' ), 10, 2 );
	}

	/**
	 * @param array $items
	 *
	 * @return array
	 */
	public function add_menu_item( $items ) {
		$items['subscribers'] = array(
			'title' => __( 'Subscribers', 'mailblaze-for-wp' ),
			'text' => __( 'Subscribers', 'mailblaze-for-wp' ),
			'slug' => self::PAGE_SLUG,
			'callback' => array( $this, 'show_page' ),
			'capability' => 'manage_options',
			'position' => 20,
		);

		return $items;
	}

	/**
	 * @param string $suffix
	 * @param string $page
	 */
	public function enqueue_assets( $suffix, $page = '' ) {
		if( $page !== self::PAGE_SLUG ) {
			return;
		}

		wp_register_script( 'mb4wp-subscribers-admin', MB4WP_PLUGIN_URL . 'assets/js/subscribers-admin.js', array( 'jquery' ), MB4WP_VERSION, true );
		wp_enqueue_script( 'mb4wp-subscribers-admin' );
		wp_localize_script( 'mb4wp-subscribers-admin', 'mb4wp_subscribers_i18n', array(
			'confirmAccountUnsubscribe' => __( 'Unsubscribe this address from the Mail Blaze account? This blacklists the address and unsubscribes it from every list.', 'mailblaze-for-wp' ),
			'confirmListUnsubscribe' => __( 'Unsubscribe this address from this list? If the list is set to add unsubscribers to the blacklist, this behaves like an account-level unsubscribe.', 'mailblaze-for-wp' ),
		) );
	}

	/**
	 * Process search and subscriber actions.
	 */
	public function handle_request() {
		if( ! $this->is_subscribers_page() ) {
			return;
		}

		if( ! $this->user_can_manage() ) {
			$this->deny_access();
			return;
		}

		if( empty( $_POST['mb4wp_subscriber_action'] ) ) {
			return;
		}

		$nonce = isset( $_POST['_mb4wp_nonce'] ) ? (string) $_POST['_mb4wp_nonce'] : '';
		if( ! $this->verify_nonce( $nonce ) ) {
			$this->messages->flash( __( '<strong>Error:</strong> The request could not be verified. Please try again.', 'mailblaze-for-wp' ), 'error' );
			$this->audit( 'nonce_rejected', $this->posted_email(), 'rejected' );
			$this->redirect_to_search( $this->posted_email() );
			return;
		}

		$action = sanitize_key( (string) $_POST['mb4wp_subscriber_action'] );
		$email = $this->posted_email();
		$result = $this->dispatch_action( $action, $_POST );

		if( ! empty( $result['duplicate'] ) ) {
			$this->redirect_to_search( $email );
			return;
		}

		if( ! empty( $result['ok'] ) ) {
			$this->messages->flash( $result['message'] );
		} else {
			$this->messages->flash( $result['message'], 'error' );
		}

		$extra = array();
		if( $action === 'edit_details' && ! empty( $_POST['list_uid'] ) ) {
			$extra['edit_list'] = sanitize_text_field( (string) $_POST['list_uid'] );
		}

		$this->redirect_to_search( $email, $extra );
	}

	/**
	 * Run a subscriber action after capability and nonce checks.
	 *
	 * @param string $action
	 * @param array  $request
	 *
	 * @return array
	 */
	public function dispatch_action( $action, array $request ) {
		$email = isset( $request['email'] ) ? $this->mailblaze->normalize_email( $request['email'] ) : '';

		if( ! $this->user_can_manage() ) {
			$this->audit( $action, $email, 'forbidden' );
			return $this->result( false, __( '<strong>Error:</strong> You do not have permission to manage subscribers.', 'mailblaze-for-wp' ) );
		}

		if( $this->is_duplicate_submit( $action, $email, $request ) ) {
			$this->audit( $action, $email, 'duplicate_ignored' );
			return array(
				'ok' => true,
				'duplicate' => true,
				'message' => '',
			);
		}

		switch( $action ) {
			case 'account_unsubscribe':
				return $this->action_account_unsubscribe( $email );
			case 'list_unsubscribe':
				$list_uid = isset( $request['list_uid'] ) ? sanitize_text_field( (string) $request['list_uid'] ) : '';
				return $this->action_list_unsubscribe( $email, $list_uid );
			case 'add_to_list':
				$list_uid = isset( $request['list_uid'] ) ? sanitize_text_field( (string) $request['list_uid'] ) : '';
				$fname = isset( $request['FNAME'] ) ? sanitize_text_field( (string) $request['FNAME'] ) : '';
				$lname = isset( $request['LNAME'] ) ? sanitize_text_field( (string) $request['LNAME'] ) : '';
				return $this->action_add_to_list( $email, $list_uid, $fname, $lname );
			case 'edit_details':
				$list_uid = isset( $request['list_uid'] ) ? sanitize_text_field( (string) $request['list_uid'] ) : '';
				$subscriber_uid = isset( $request['subscriber_uid'] ) ? sanitize_text_field( (string) $request['subscriber_uid'] ) : '';
				$fields = isset( $request['fields'] ) && is_array( $request['fields'] ) ? $request['fields'] : array();
				return $this->action_edit_details( $email, $list_uid, $subscriber_uid, $fields );
			default:
				$this->audit( $action, $email, 'unknown_action' );
				return $this->result( false, __( '<strong>Error:</strong> Unknown subscriber action.', 'mailblaze-for-wp' ) );
		}
	}

	/**
	 * Look up an address across every list.
	 *
	 * @param string $email_address
	 *
	 * @return array
	 */
	public function search( $email_address ) {
		$email = $this->mailblaze->normalize_email( $email_address );
		$payload = array(
			'email' => $email,
			'found' => false,
			'rows' => array(),
			'error' => '',
			'not_found_message' => '',
		);

		if( $email === '' || ! is_email( $email ) ) {
			$payload['error'] = __( 'Please enter a valid email address.', 'mailblaze-for-wp' );
			$this->last_search = $payload;
			return $payload;
		}

		$matches = $this->mailblaze->find_subscriber_across_lists( $email );
		if( $this->mailblaze->has_error() ) {
			$payload['error'] = $this->api_error_notice( $this->mailblaze->get_error_message() );
			$this->audit( 'search', $email, 'error' );
			$this->last_search = $payload;
			return $payload;
		}

		if( empty( $matches ) ) {
			$payload['not_found_message'] = __( 'Not found on any list', 'mailblaze-for-wp' );
			$this->audit( 'search', $email, 'not_found' );
			$this->last_search = $payload;
			return $payload;
		}

		foreach( $matches as $match ) {
			$row = array(
				'list_uid' => $match['list_uid'],
				'list_name' => $match['list_name'],
				'status' => strtolower( (string) $match['status'] ),
				'subscriber_uid' => $match['subscriber_uid'],
				'details' => null,
				'fields' => array(),
			);

			$details = $this->mailblaze->get_subscriber_details( $match['list_uid'], $match['subscriber_uid'] );
			if( is_object( $details ) ) {
				$row['details'] = $details;
			}

			$row['fields'] = $this->mailblaze->get_list_fields( $match['list_uid'] );
			$payload['rows'][] = $row;
		}

		$payload['found'] = true;
		$this->audit( 'search', $email, 'found:' . count( $payload['rows'] ) );
		$this->last_search = $payload;
		return $payload;
	}

	/**
	 * Lists available for "Add to list".
	 *
	 * @return array list_uid => name
	 */
	public function get_list_choices() {
		$choices = array();
		$lists = $this->mailblaze->get_all_lists();

		foreach( $lists as $list ) {
			$list_uid = '';
			$list_name = '';

			if( isset( $list->general->list_uid ) ) {
				$list_uid = $list->general->list_uid;
				$list_name = isset( $list->general->name ) ? $list->general->name : $list_uid;
			} elseif( isset( $list->list_uid ) ) {
				$list_uid = $list->list_uid;
				$list_name = isset( $list->name ) ? $list->name : $list_uid;
			}

			if( $list_uid !== '' ) {
				$choices[ $list_uid ] = $list_name;
			}
		}

		return $choices;
	}

	/**
	 * Show the Subscribers page.
	 */
	public function show_page() {
		if( ! $this->user_can_manage() ) {
			$this->deny_access();
			return;
		}

		$email = '';
		if( ! empty( $_GET['email'] ) ) {
			$email = $this->mailblaze->normalize_email( wp_unslash( (string) $_GET['email'] ) );
		} elseif( ! empty( $_POST['email'] ) ) {
			$email = $this->posted_email();
		}

		$search = array(
			'email' => $email,
			'found' => false,
			'rows' => array(),
			'error' => '',
			'not_found_message' => '',
		);

		$email_submitted = array_key_exists( 'email', $_GET );
		if( $email_submitted && $email === '' ) {
			$search['error'] = __( 'Please enter an email address.', 'mailblaze-for-wp' );
			$this->messages->flash( $this->api_error_notice( $search['error'] ), 'error' );
		} elseif( $email !== '' ) {
			$search = $this->search( $email );
			if( ! empty( $search['error'] ) ) {
				$this->messages->flash( $search['error'], 'error' );
			}
		}

		$lists = $this->get_list_choices();
		if( $this->mailblaze->has_error() && empty( $lists ) ) {
			$this->messages->flash( $this->api_error_notice( $this->mailblaze->get_error_message() ), 'error' );
		}

		$edit_list_uid = ! empty( $_GET['edit_list'] ) ? sanitize_text_field( (string) $_GET['edit_list'] ) : '';
		$admin = $this;
		$messages = $this->messages;
		require MB4WP_PLUGIN_DIR . 'includes/views/subscribers.php';
	}

	/**
	 * @param string $email
	 *
	 * @return array
	 */
	protected function action_account_unsubscribe( $email ) {
		if( $email === '' || ! is_email( $email ) ) {
			$this->audit( 'account_unsubscribe', $email, 'invalid_email' );
			return $this->result( false, __( '<strong>Error:</strong> Please enter a valid email address.', 'mailblaze-for-wp' ) );
		}

		$ok = $this->mailblaze->account_unsubscribe( $email, 'Unsubscribed from WordPress admin' );
		if( ! $ok ) {
			$this->audit( 'account_unsubscribe', $email, 'error' );
			return $this->result( false, $this->api_error_notice( $this->mailblaze->get_error_message() ) );
		}

		$this->audit( 'account_unsubscribe', $email, 'success' );
		return $this->result( true, __( '<strong>Success!</strong> The address was unsubscribed from the Mail Blaze account.', 'mailblaze-for-wp' ) );
	}

	/**
	 * @param string $email
	 * @param string $list_uid
	 *
	 * @return array
	 */
	protected function action_list_unsubscribe( $email, $list_uid ) {
		if( $email === '' || ! is_email( $email ) || $list_uid === '' ) {
			$this->audit( 'list_unsubscribe', $email, 'invalid_input' );
			return $this->result( false, __( '<strong>Error:</strong> Please provide a valid email address and list.', 'mailblaze-for-wp' ) );
		}

		$ok = $this->mailblaze->list_unsubscribe( $list_uid, $email );
		if( ! $ok ) {
			$this->audit( 'list_unsubscribe', $email, 'error' );
			return $this->result( false, $this->api_error_notice( $this->mailblaze->get_error_message() ) );
		}

		$this->audit( 'list_unsubscribe', $email, 'success:' . $list_uid );
		return $this->result( true, __( '<strong>Success!</strong> The address was unsubscribed from this list.', 'mailblaze-for-wp' ) );
	}

	/**
	 * @param string $email
	 * @param string $list_uid
	 * @param string $fname
	 * @param string $lname
	 *
	 * @return array
	 */
	protected function action_add_to_list( $email, $list_uid, $fname, $lname ) {
		if( $email === '' || ! is_email( $email ) || $list_uid === '' ) {
			$this->audit( 'add_to_list', $email, 'invalid_input' );
			return $this->result( false, __( '<strong>Error:</strong> Please provide a valid email address and list.', 'mailblaze-for-wp' ) );
		}

		$args = array(
			'EMAIL' => $email,
			'merge_fields' => array(),
		);
		if( $fname !== '' ) {
			$args['merge_fields']['FNAME'] = $fname;
		}
		if( $lname !== '' ) {
			$args['merge_fields']['LNAME'] = $lname;
		}

		$result = $this->mailblaze->list_subscribe( $list_uid, $email, $args, false );
		if( $result === null ) {
			$message = $this->mailblaze->get_error_message();
			if( is_object( $message ) ) {
				$message = $message->getMessage();
			}
			$this->audit( 'add_to_list', $email, 'blocked_or_error' );
			return $this->result( false, '<strong>' . esc_html__( 'Error:', 'mailblaze-for-wp' ) . '</strong> ' . esc_html( (string) $message ) );
		}

		$this->audit( 'add_to_list', $email, 'success:' . $list_uid );
		return $this->result( true, __( '<strong>Success!</strong> The address was added to the selected list.', 'mailblaze-for-wp' ) );
	}

	/**
	 * @param string $email
	 * @param string $list_uid
	 * @param string $subscriber_uid
	 * @param array  $posted_fields
	 *
	 * @return array
	 */
	protected function action_edit_details( $email, $list_uid, $subscriber_uid, array $posted_fields ) {
		if( $email === '' || ! is_email( $email ) || $list_uid === '' || $subscriber_uid === '' ) {
			$this->audit( 'edit_details', $email, 'invalid_input' );
			return $this->result( false, __( '<strong>Error:</strong> Please provide a valid email address, list, and subscriber.', 'mailblaze-for-wp' ) );
		}

		$details = $this->mailblaze->get_subscriber_details( $list_uid, $subscriber_uid );
		if( ! is_object( $details ) ) {
			$this->audit( 'edit_details', $email, 'error' );
			return $this->result( false, $this->api_error_notice( $this->mailblaze->get_error_message() ) );
		}

		$list_fields = $this->mailblaze->get_list_fields( $list_uid );
		$prepared = $this->prepare_changed_fields( $details, $list_fields, $posted_fields );
		if( ! empty( $prepared['error'] ) ) {
			$this->audit( 'edit_details', $email, 'validation_error' );
			return $this->result( false, $prepared['error'] );
		}

		if( empty( $prepared['changed'] ) ) {
			$this->audit( 'edit_details', $email, 'no_changes' );
			return $this->result( true, __( '<strong>Success!</strong> No subscriber details were changed.', 'mailblaze-for-wp' ) );
		}

		$payload = $prepared['changed'];
		$payload['EMAIL'] = $email;

		$ok = $this->mailblaze->update_subscriber_details( $list_uid, $subscriber_uid, $payload );
		if( ! $ok ) {
			$this->audit( 'edit_details', $email, 'error' );
			return $this->result( false, $this->api_error_notice( $this->mailblaze->get_error_message() ) );
		}

		$this->audit( 'edit_details', $email, 'success:' . $list_uid );
		return $this->result( true, __( '<strong>Success!</strong> Subscriber details were updated on the selected list.', 'mailblaze-for-wp' ) );
	}

	/**
	 * Build the changed-only field payload and validate required fields.
	 *
	 * @param object $details
	 * @param array  $list_fields
	 * @param array  $posted_fields
	 *
	 * @return array
	 */
	public function prepare_changed_fields( $details, array $list_fields, array $posted_fields ) {
		$changed = array();
		$required_values = array();
		$field_map = $this->index_list_fields( $list_fields );

		$editable_tags = array( 'FNAME', 'LNAME' );
		foreach( $field_map as $tag => $field ) {
			if( $tag === 'EMAIL' ) {
				continue;
			}
			if( ! in_array( $tag, $editable_tags, true ) ) {
				$editable_tags[] = $tag;
			}
		}

		foreach( $editable_tags as $tag ) {
			$field = isset( $field_map[ $tag ] ) ? $field_map[ $tag ] : null;
			$type = $field ? $this->field_type( $field ) : 'text';
			$required = $field ? $this->field_is_required( $field ) : false;
			$posted_present = array_key_exists( $tag, $posted_fields ) || ( $this->is_multi_value_type( $type ) && array_key_exists( $tag, $posted_fields ) );

			if( $this->is_multi_value_type( $type ) && ! array_key_exists( $tag, $posted_fields ) ) {
				$posted_value = array();
				$posted_present = true;
			} elseif( array_key_exists( $tag, $posted_fields ) ) {
				$posted_value = $posted_fields[ $tag ];
			} else {
				continue;
			}

			$normalized_posted = $this->normalize_field_value( $posted_value, $type );
			$current_value = $this->current_field_value( $details, $tag );
			$normalized_current = $this->normalize_field_value( $current_value, $type );

			if( $required && $this->is_empty_field_value( $normalized_posted ) ) {
				$label = $field && ! empty( $field->label ) ? $field->label : $tag;
				return array(
					'changed' => array(),
					'error' => sprintf(
						/* translators: %s: field label */
						__( '<strong>Error:</strong> The required field "%s" cannot be left empty.', 'mailblaze-for-wp' ),
						esc_html( $label )
					),
				);
			}

			$serialized = $this->serialize_field_value( $normalized_posted, $type );
			if( $required && ! $this->is_empty_field_value( $normalized_posted ) ) {
				$required_values[ $tag ] = $serialized;
			}

			if( $this->field_values_differ( $normalized_posted, $normalized_current, $type ) ) {
				$changed[ $tag ] = $serialized;
			}
		}

		if( empty( $changed ) ) {
			return array(
				'changed' => array(),
				'error' => '',
			);
		}

		// Mail Blaze rejects the whole update when a required tag is omitted.
		return array(
			'changed' => array_merge( $required_values, $changed ),
			'error' => '',
		);
	}

	/**
	 * Render an input for a list field.
	 *
	 * @param object|array $field
	 * @param mixed        $value
	 * @param string       $name_prefix
	 */
	public function render_field_input( $field, $value, $name_prefix = 'fields' ) {
		$tag = is_object( $field ) ? $field->tag : $field['tag'];
		$type = $this->field_type( $field );
		$required = $this->field_is_required( $field );
		$name = $name_prefix . '[' . $tag . ']';
		$id = 'mb4wp-field-' . strtolower( $tag );
		$required_attr = $required ? ' required' : '';

		if( $type === 'textarea' ) {
			printf(
				'<textarea class="widefat" rows="4" id="%1$s" name="%2$s"%3$s>%4$s</textarea>',
				esc_attr( $id ),
				esc_attr( $name ),
				$required_attr,
				esc_textarea( is_array( $value ) ? implode( ', ', $value ) : (string) $value )
			);
			return;
		}

		if( $type === 'dropdown' ) {
			echo '<select class="widefat" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"' . $required_attr . '>';
			echo '<option value="">' . esc_html__( '— Select —', 'mailblaze-for-wp' ) . '</option>';
			foreach( $this->field_choices( $field ) as $choice_value => $choice_label ) {
				printf(
					'<option value="%1$s"%2$s>%3$s</option>',
					esc_attr( $choice_value ),
					selected( (string) $value, (string) $choice_value, false ),
					esc_html( $choice_label )
				);
			}
			echo '</select>';
			return;
		}

		if( $this->is_multi_value_type( $type ) ) {
			$selected_values = $this->normalize_field_value( $value, $type );
			echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="" />';
			foreach( $this->field_choices( $field ) as $choice_value => $choice_label ) {
				$checked = in_array( (string) $choice_value, $selected_values, true ) ? ' checked' : '';
				printf(
					'<label style="display:block;"><input type="checkbox" name="%1$s[]" value="%2$s"%3$s /> %4$s</label>',
					esc_attr( $name ),
					esc_attr( $choice_value ),
					$checked,
					esc_html( $choice_label )
				);
			}
			return;
		}

		$input_type = 'text';
		if( $type === 'number' ) {
			$input_type = 'number';
		} elseif( $type === 'date' ) {
			$input_type = 'date';
		} elseif( $type === 'datetime' ) {
			$input_type = 'datetime-local';
			$value = $this->datetime_local_value( $value );
		}

		printf(
			'<input class="widefat" type="%1$s" id="%2$s" name="%3$s" value="%4$s"%5$s />',
			esc_attr( $input_type ),
			esc_attr( $id ),
			esc_attr( $name ),
			esc_attr( is_array( $value ) ? implode( ', ', $value ) : (string) $value ),
			$required_attr
		);
	}

	/**
	 * @param mixed $field
	 *
	 * @return string
	 */
	public function field_type( $field ) {
		$type = '';
		if( is_object( $field ) ) {
			if( isset( $field->type->identifier ) ) {
				$type = $field->type->identifier;
			} elseif( isset( $field->field_type ) ) {
				$type = $field->field_type;
			} elseif( isset( $field->type ) && is_string( $field->type ) ) {
				$type = $field->type;
			}
		} elseif( is_array( $field ) ) {
			if( isset( $field['type']['identifier'] ) ) {
				$type = $field['type']['identifier'];
			} elseif( isset( $field['type'] ) && is_string( $field['type'] ) ) {
				$type = $field['type'];
			}
		}

		$type = strtolower( (string) $type );
		if( $type === 'multiselect' || $type === 'checkbox' ) {
			return $type;
		}

		return $type !== '' ? $type : 'text';
	}

	/**
	 * Plain label for a Mail Blaze subscriber status.
	 *
	 * @param string $status
	 *
	 * @return string
	 */
	public function status_label( $status ) {
		$status = strtolower( trim( (string) $status ) );
		$labels = array(
			'confirmed' => __( 'Subscribed', 'mailblaze-for-wp' ),
			'subscribed' => __( 'Subscribed', 'mailblaze-for-wp' ),
			'unconfirmed' => __( 'Waiting for confirmation', 'mailblaze-for-wp' ),
			'unsubscribed' => __( 'Unsubscribed', 'mailblaze-for-wp' ),
			'blacklisted' => __( 'Blacklisted', 'mailblaze-for-wp' ),
		);

		if( isset( $labels[ $status ] ) ) {
			return $labels[ $status ];
		}

		if( $status === '' ) {
			return __( 'Unknown', 'mailblaze-for-wp' );
		}

		return ucwords( str_replace( array( '_', '-' ), ' ', $status ) );
	}

	/**
	 * @return bool
	 */
	public function user_can_manage() {
		return current_user_can( 'manage_options' );
	}

	/**
	 * @param string $nonce
	 *
	 * @return bool
	 */
	public function verify_nonce( $nonce ) {
		return (bool) wp_verify_nonce( $nonce, self::NONCE_ACTION );
	}

	/**
	 * @param string $action
	 * @param string $email
	 * @param string $result
	 */
	public function audit( $action, $email, $result ) {
		$user = 'unknown';
		if( function_exists( 'wp_get_current_user' ) ) {
			$current = wp_get_current_user();
			if( is_object( $current ) && ! empty( $current->user_login ) ) {
				$user = $current->user_login;
			}
		}

		$message = sprintf(
			'Admin subscribers action=%s user=%s email=%s result=%s',
			$action,
			$user,
			$email,
			$result
		);

		try {
			mb4wp( 'log' )->info( $message );
		} catch( Exception $e ) {
			// Logging must never break admin handling.
		}
	}

	/**
	 * @param array $list_fields
	 *
	 * @return array
	 */
	protected function index_list_fields( array $list_fields ) {
		$map = array();
		foreach( $list_fields as $field ) {
			$tag = '';
			if( is_object( $field ) && isset( $field->tag ) ) {
				$tag = strtoupper( (string) $field->tag );
			} elseif( is_array( $field ) && isset( $field['tag'] ) ) {
				$tag = strtoupper( (string) $field['tag'] );
			}
			if( $tag !== '' ) {
				$map[ $tag ] = $field;
			}
		}
		return $map;
	}

	/**
	 * @param mixed $field
	 *
	 * @return bool
	 */
	protected function field_is_required( $field ) {
		$required = '';
		if( is_object( $field ) && isset( $field->required ) ) {
			$required = $field->required;
		} elseif( is_array( $field ) && isset( $field['required'] ) ) {
			$required = $field['required'];
		}

		return $required === true || $required === 'yes' || $required === 1 || $required === '1';
	}

	/**
	 * @param mixed $field
	 *
	 * @return array
	 */
	public function field_choices( $field ) {
		$options = array();
		if( is_object( $field ) && isset( $field->options ) ) {
			$options = $field->options;
		} elseif( is_array( $field ) && isset( $field['options'] ) ) {
			$options = $field['options'];
		}

		$choices = array();
		foreach( (array) $options as $value => $label ) {
			if( is_object( $label ) ) {
				$choice_value = isset( $label->value ) ? $label->value : $value;
				$choice_label = isset( $label->name ) ? $label->name : $choice_value;
			} else {
				$choice_value = is_int( $value ) ? $label : $value;
				$choice_label = $label;
			}
			$choices[ (string) $choice_value ] = (string) $choice_label;
		}

		return $choices;
	}

	/**
	 * @param object $details
	 * @param string $tag
	 *
	 * @return mixed
	 */
	public function current_field_value( $details, $tag ) {
		if( isset( $details->{$tag} ) ) {
			return $details->{$tag};
		}

		$lower = strtolower( $tag );
		if( isset( $details->{$lower} ) ) {
			return $details->{$lower};
		}

		return '';
	}

	/**
	 * @param mixed  $value
	 * @param string $type
	 *
	 * @return mixed
	 */
	public function normalize_field_value( $value, $type ) {
		if( $this->is_multi_value_type( $type ) ) {
			if( is_string( $value ) ) {
				$decoded = json_decode( $value, true );
				if( is_array( $decoded ) ) {
					$value = $decoded;
				} elseif( $value === '' ) {
					$value = array();
				} else {
					$value = array_map( 'trim', explode( ',', $value ) );
				}
			}
			$values = array();
			foreach( (array) $value as $item ) {
				$item = trim( (string) $item );
				if( $item !== '' ) {
					$values[] = $item;
				}
			}
			$values = array_values( array_unique( $values ) );
			sort( $values );
			return $values;
		}

		if( is_array( $value ) ) {
			$value = implode( ', ', $value );
		}

		return trim( (string) $value );
	}

	/**
	 * @param mixed  $posted
	 * @param mixed  $current
	 * @param string $type
	 *
	 * @return bool
	 */
	protected function field_values_differ( $posted, $current, $type ) {
		if( $this->is_multi_value_type( $type ) ) {
			return $posted !== $current;
		}

		return (string) $posted !== (string) $current;
	}

	/**
	 * @param mixed $value
	 *
	 * @return bool
	 */
	protected function is_empty_field_value( $value ) {
		if( is_array( $value ) ) {
			return empty( $value );
		}

		return trim( (string) $value ) === '';
	}

	/**
	 * @param mixed  $value
	 * @param string $type
	 *
	 * @return mixed
	 */
	protected function serialize_field_value( $value, $type ) {
		if( $this->is_multi_value_type( $type ) ) {
			return is_array( $value ) ? implode( ',', $value ) : (string) $value;
		}

		return (string) $value;
	}

	/**
	 * @param string $type
	 *
	 * @return bool
	 */
	protected function is_multi_value_type( $type ) {
		return in_array( $type, array( 'checkbox', 'multiselect' ), true );
	}

	/**
	 * @param mixed $value
	 *
	 * @return string
	 */
	protected function datetime_local_value( $value ) {
		$value = trim( (string) $value );
		if( $value === '' ) {
			return '';
		}

		$value = str_replace( ' ', 'T', $value );
		return substr( $value, 0, 16 );
	}

	/**
	 * @param string $action
	 * @param string $email
	 * @param array  $request
	 *
	 * @return bool
	 */
	protected function is_duplicate_submit( $action, $email, array $request ) {
		$list_uid = isset( $request['list_uid'] ) ? (string) $request['list_uid'] : '';
		$fields = isset( $request['fields'] ) && is_array( $request['fields'] ) ? $request['fields'] : array();
		ksort( $fields );
		$key = md5( $action . '|' . $email . '|' . $list_uid . '|' . json_encode( $fields ) );

		if( isset( $this->action_locks[ $key ] ) ) {
			return true;
		}
		$this->action_locks[ $key ] = true;

		if( function_exists( 'get_transient' ) && function_exists( 'set_transient' ) ) {
			$transient_key = 'mb4wp_sub_lock_' . $key;
			if( get_transient( $transient_key ) ) {
				return true;
			}
			set_transient( $transient_key, 1, 8 );
		}

		return false;
	}

	/**
	 * @return bool
	 */
	protected function is_subscribers_page() {
		return isset( $_GET['page'] ) && $_GET['page'] === 'mailblaze-for-wp-' . self::PAGE_SLUG;
	}

	/**
	 * @return string
	 */
	protected function posted_email() {
		if( empty( $_POST['email'] ) ) {
			return '';
		}

		return $this->mailblaze->normalize_email( wp_unslash( (string) $_POST['email'] ) );
	}

	/**
	 * @param string $email
	 * @param array  $extra
	 */
	protected function redirect_to_search( $email, array $extra = array() ) {
		$url = admin_url( 'admin.php?page=mailblaze-for-wp-' . self::PAGE_SLUG );
		$args = array();
		if( $email !== '' ) {
			$args['email'] = $email;
		}
		foreach( $extra as $key => $value ) {
			if( $value === '' || $value === null ) {
				continue;
			}
			$args[ $key ] = $value;
		}
		if( ! empty( $args ) ) {
			$url = add_query_arg( $args, $url );
		}
		$this->last_redirect_url = $url;

		if( defined( 'MB4WP_TESTING' ) && MB4WP_TESTING ) {
			return;
		}

		if( function_exists( 'wp_safe_redirect' ) ) {
			wp_safe_redirect( $url );
			exit;
		}
	}

	/**
	 *
	 */
	protected function deny_access() {
		if( defined( 'MB4WP_TESTING' ) && MB4WP_TESTING ) {
			$GLOBALS['mb4wp_test_denied'] = true;
			return;
		}

		if( function_exists( 'wp_die' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage Mail Blaze subscribers.', 'mailblaze-for-wp' ) );
		}
	}

	/**
	 * @param bool   $ok
	 * @param string $message
	 *
	 * @return array
	 */
	protected function result( $ok, $message ) {
		return array(
			'ok' => (bool) $ok,
			'duplicate' => false,
			'message' => $message,
		);
	}

	/**
	 * @param string $error_message
	 *
	 * @return string
	 */
	protected function api_error_notice( $error_message ) {
		$error_message = trim( (string) $error_message );
		if( $error_message === '' ) {
			$error_message = __( 'Mail Blaze returned an unexpected error.', 'mailblaze-for-wp' );
		}

		return '<strong>' . esc_html__( 'Error:', 'mailblaze-for-wp' ) . '</strong> ' . esc_html( $error_message );
	}
}
