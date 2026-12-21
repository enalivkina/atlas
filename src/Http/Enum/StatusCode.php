<?php

declare(strict_types=1);

namespace Atlas\Http\Enum;

enum StatusCode: int
{
    case STATUS_CONTINUE = 100;
    case STATUS_SWITCHING_PROTOCOLS = 101;
    case STATUS_PROCESSING = 102;
    case STATUS_EARLY_HINTS = 103;
    case STATUS_OK = 200;
    case STATUS_CREATED = 201;
    case STATUS_ACCEPTED = 202;
    case STATUS_NON_AUTHORITATIVE_INFORMATION = 203;
    case STATUS_NO_CONTENT = 204;
    case STATUS_RESET_CONTENT = 205;
    case STATUS_PARTIAL_CONTENT = 206;
    case STATUS_MULTI_STATUS = 207;
    case STATUS_ALREADY_REPORTED = 208;
    case STATUS_IM_USED = 226;
    case STATUS_MULTIPLE_CHOICES = 300;
    case STATUS_MOVED_PERMANENTLY = 301;
    case STATUS_FOUND = 302;
    case STATUS_SEE_OTHER = 303;
    case STATUS_NOT_MODIFIED = 304;
    case STATUS_USE_PROXY = 305;
    case STATUS_TEMPORARY_REDIRECT = 307;
    case STATUS_PERMANENT_REDIRECT = 308;
    case STATUS_BAD_REQUEST = 400;
    case STATUS_UNAUTHORIZED = 401;
    case STATUS_PAYMENT_REQUIRED = 402;
    case STATUS_FORBIDDEN = 403;
    case STATUS_NOT_FOUND = 404;
    case STATUS_METHOD_NOT_ALLOWED = 405;
    case STATUS_NOT_ACCEPTABLE = 406;
    case STATUS_PROXY_AUTHENTICATION_REQUIRED = 407;
    case STATUS_REQUEST_TIMEOUT = 408;
    case STATUS_CONFLICT = 409;
    case STATUS_GONE = 410;
    case STATUS_LENGTH_REQUIRED = 411;
    case STATUS_PRECONDITION_FAILED = 412;
    case STATUS_REQUEST_ENTITY_TOO_LARGE = 413;
    case STATUS_REQUEST_URI_TOO_LARGE = 414;
    case STATUS_UNSUPPORTED_MEDIA_TYPE = 415;
    case STATUS_REQUESTED_RANGE_NOT_SATISFIED = 416;
    case STATUS_EXPECTATION_FAILED = 417;
    case STATUS_IM_A_TEAPOT = 418;
    case STATUS_UNPROCESSABLE_ENTITY = 422;
    case STATUS_LOCKED = 423;
    case STATUS_FAILED_DEPENDENCY = 424;
    case STATUS_TOO_EARLY = 425;
    case STATUS_UPGRADE_REQUIRED = 426;
    case STATUS_PRECONDITION_REQUIRED = 428;
    case STATUS_TOO_MANY_REQUESTS = 429;
    case STATUS_REQUEST_HEADER_FIELDS_TOO_LARGE = 431;
    case STATUS_UNAVAILABLE_FOR_LEGAL_READ = 451;
    case STATUS_INTERNAL_SERVER_ERROR = 500;
    case STATUS_NOT_IMPLEMENTED = 501;
    case STATUS_BAD_GATEWAY = 502;
    case STATUS_SERVICE_UNAVAILABLE = 503;
    case STATUS_GATEWAY_TIMEOUT = 504;
    case STATUS_HTTP_VERSION_NOT_SUPPORTED = 505;
    case STATUS_VARIANT_ALSO_NEGOTIATES = 506;
    case STATUS_INSUFFICIENT_STORAGE = 507;
    case STATUS_LOOP_DETECTED = 508;
    case STATUS_NOT_EXTENDED = 510;
    case STATUS_NETWORK_AUTHENTICATION_REQUIRED = 511;

    public function reasonPhrase(): string
    {
        return match ($this) {
            self::STATUS_CONTINUE => 'Continue',
            self::STATUS_SWITCHING_PROTOCOLS => 'Switching Protocols',
            self::STATUS_PROCESSING => 'Processing',
            self::STATUS_EARLY_HINTS => 'Early Hints',
            self::STATUS_OK => 'OK',
            self::STATUS_CREATED => 'Created',
            self::STATUS_ACCEPTED => 'Accepted',
            self::STATUS_NON_AUTHORITATIVE_INFORMATION => 'Non-Authoritative Information',
            self::STATUS_NO_CONTENT => 'No Content',
            self::STATUS_RESET_CONTENT => 'Reset Content',
            self::STATUS_PARTIAL_CONTENT => 'Partial Content',
            self::STATUS_MULTI_STATUS => 'Multi-Status',
            self::STATUS_ALREADY_REPORTED => 'Already Reported',
            self::STATUS_IM_USED => 'IM Used',
            self::STATUS_MULTIPLE_CHOICES => 'Multiple Choices',
            self::STATUS_MOVED_PERMANENTLY => 'Moved Permanently',
            self::STATUS_FOUND => 'Found',
            self::STATUS_SEE_OTHER => 'See Other',
            self::STATUS_NOT_MODIFIED => 'Not Modified',
            self::STATUS_USE_PROXY => 'Use Proxy',
            self::STATUS_TEMPORARY_REDIRECT => 'Temporary Redirect',
            self::STATUS_PERMANENT_REDIRECT => 'Permanent Redirect',
            self::STATUS_BAD_REQUEST => 'Bad Request',
            self::STATUS_UNAUTHORIZED => 'Unauthorized',
            self::STATUS_PAYMENT_REQUIRED => 'Payment Required',
            self::STATUS_FORBIDDEN => 'Forbidden',
            self::STATUS_NOT_FOUND => 'Not Found',
            self::STATUS_METHOD_NOT_ALLOWED => 'Method Not Allowed',
            self::STATUS_NOT_ACCEPTABLE => 'Not Acceptable',
            self::STATUS_PROXY_AUTHENTICATION_REQUIRED => 'Proxy Authentication Required',
            self::STATUS_REQUEST_TIMEOUT => 'Request Timeout',
            self::STATUS_CONFLICT => 'Conflict',
            self::STATUS_GONE => 'Gone',
            self::STATUS_LENGTH_REQUIRED => 'Length Required',
            self::STATUS_PRECONDITION_FAILED => 'Precondition Failed',
            self::STATUS_REQUEST_ENTITY_TOO_LARGE => 'Payload Too Large',
            self::STATUS_REQUEST_URI_TOO_LARGE => 'URI Too Long',
            self::STATUS_UNSUPPORTED_MEDIA_TYPE => 'Unsupported Media Type',
            self::STATUS_REQUESTED_RANGE_NOT_SATISFIED => 'Range Not Satisfiable',
            self::STATUS_EXPECTATION_FAILED => 'Expectation Failed',
            self::STATUS_IM_A_TEAPOT => "I'm a teapot",
            self::STATUS_UNPROCESSABLE_ENTITY => 'Unprocessable Entity',
            self::STATUS_LOCKED => 'Locked',
            self::STATUS_FAILED_DEPENDENCY => 'Failed Dependency',
            self::STATUS_TOO_EARLY => 'Too Early',
            self::STATUS_UPGRADE_REQUIRED => 'Upgrade Required',
            self::STATUS_PRECONDITION_REQUIRED => 'Precondition Required',
            self::STATUS_TOO_MANY_REQUESTS => 'Too Many Requests',
            self::STATUS_REQUEST_HEADER_FIELDS_TOO_LARGE => 'Request Header Fields Too Large',
            self::STATUS_UNAVAILABLE_FOR_LEGAL_READ => 'Unavailable For Legal Reasons',
            self::STATUS_INTERNAL_SERVER_ERROR => 'Internal Server Error',
            self::STATUS_NOT_IMPLEMENTED => 'Not Implemented',
            self::STATUS_BAD_GATEWAY => 'Bad Gateway',
            self::STATUS_SERVICE_UNAVAILABLE => 'Service Unavailable',
            self::STATUS_GATEWAY_TIMEOUT => 'Gateway Timeout',
            self::STATUS_HTTP_VERSION_NOT_SUPPORTED => 'HTTP Version Not Supported',
            self::STATUS_VARIANT_ALSO_NEGOTIATES => 'Variant Also Negotiates',
            self::STATUS_INSUFFICIENT_STORAGE => 'Insufficient Storage',
            self::STATUS_LOOP_DETECTED => 'Loop Detected',
            self::STATUS_NOT_EXTENDED => 'Not Extended',
            self::STATUS_NETWORK_AUTHENTICATION_REQUIRED => 'Network Authentication Required',
        };
    }
}
