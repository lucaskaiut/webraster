import type { Permission } from '@/shared/constants/permissions'
import type { TenantTheme } from '@/shared/theme/theme'

export interface Role {
  id: number
  name: string
  description: string | null
  permissions?: Permission[]
}

export type UserType = 'staff' | 'technician' | 'client'

export interface User {
  id: string
  name: string
  email: string
  phone: string | null
  document: string | null
  type: UserType
  type_label?: string
  is_master: boolean
  is_primary?: boolean
  client_id?: string | null
  zip?: string | null
  street?: string | null
  number?: string | null
  complement?: string | null
  neighborhood?: string | null
  city?: string | null
  state?: string | null
  base_address?: string | null
  latitude?: number | null
  longitude?: number | null
  technician_active?: boolean
  stock_id?: string | null
  stock?: Stock | null
  work_hours?: UserWorkHour[]
  roles?: Role[]
  created_at: string | null
  updated_at: string | null
}

export interface TenantVehicleAlertDefault {
  type: AlertType
  alarm_code: string | null
  is_enabled: boolean
  notify_in_app: boolean
  notify_monitoring: boolean
  notify_push: boolean
  notify_email: boolean
}

export interface Tenant {
  id: string
  name: string
  identifier: string
  /** Subdomínio do painel ({identifier}.nuvemax.srv.br), provisionado na criação. */
  domain?: string | null
  domain_url?: string | null
  domain_status?: 'pending' | 'active' | 'failed' | null
  domain_error?: string | null
  document: string
  email: string
  phone: string | null
  logo_path: string | null
  logo_url: string | null
  favicon_path: string | null
  favicon_url: string | null
  theme?: TenantTheme | null
  signature_path: string | null
  signature_url: string | null
  late_fine_percent: string | null
  late_interest_percent: string | null
  app_name: string | null
  app_icon_path: string | null
  app_icon_url: string | null
  app_logo_path: string | null
  app_logo_url: string | null
  app_primary_color: string | null
  app_secondary_color: string | null
  /** Link próprio do app na Play Store (vazio = link padrão). */
  app_android_url?: string | null
  /** Link curto de download no domínio da empresa ({domínio}/aplicativo). */
  app_download_url?: string | null
  require_equipment_loan_acceptance: boolean
  equipment_loan_term: string | null
  vehicle_alert_defaults?: TenantVehicleAlertDefault[] | null
  traccar_server_ip: string | null
  traccar_server_dns: string | null
  is_umbrella?: boolean
  /** Empresa inativa tem o acesso bloqueado (definido pelo umbrella). */
  is_active: boolean
  /** Módulos liberados pelo umbrella; o umbrella tem todos. */
  modules: TenantModuleKey[]
  users_count?: number
  subscription?: Subscription | null
  created_at: string | null
  updated_at: string | null
}

export type TenantModuleKey =
  | 'tracking'
  | 'geofences'
  | 'alerts'
  | 'reports'
  | 'service_orders'
  | 'contracts'
  | 'finance'
  | 'crm'
  | 'assistant'

export interface TenantOverview {
  companies: { total: number; active: number; inactive: number }
  users: number
  recent: Tenant[]
}

export interface TenantModule {
  key: TenantModuleKey
  label: string
  description: string
  /** Módulos que precisam estar ativos junto. */
  requires: TenantModuleKey[]
}

export interface AvailableTenant {
  id: string
  name: string
  is_home?: boolean
  is_umbrella?: boolean
  logo_url?: string | null
  favicon_url?: string | null
  theme?: TenantTheme | null
}

export interface ApiToken {
  id: number
  name: string
  permissions: string[] | null
  last_used_at: string | null
  expires_at: string | null
  created_at: string | null
}

export interface Webhook {
  id: number
  name: string
  url: string
  method: string
  event: string
  headers: Record<string, string> | null
  query_params: Record<string, string> | null
  body_template: Record<string, unknown> | null
  is_active: boolean
  description: string | null
  created_at: string | null
  updated_at: string | null
}

export interface WebhookLog {
  id: number
  status_code: number | null
  response_body: string | null
  request_payload: Record<string, unknown> | null
  error_message: string | null
  duration_ms: number | null
  created_at: string | null
}

export interface AuditLog {
  id: number
  action: string
  entity_type: string | null
  entity_id: string | null
  details: Record<string, unknown> | null
  ip: string | null
  user: { id: string; name: string; email: string } | null
  created_at: string | null
}

export interface Session {
  user: User
  tenant: Tenant
  roles: Role[]
  permissions: Permission[]
  /** Permissões liberadas pelos módulos do tenant em contexto. */
  available_permissions: Permission[]
  is_master: boolean
  available_tenants: AvailableTenant[]
}

export interface Plan {
  id: string
  name: string
  description: string | null
  price: string
  recurrence_value: number
  recurrence_unit: 'days' | 'weeks' | 'months' | 'years'
  free_trial_days: number
  trial_days?: number
  is_trial?: boolean
  requires_immediate_payment?: boolean
  active: boolean
  created_at: string | null
  updated_at: string | null
}

export interface SubscriptionEvent {
  id: number
  event: string
  payload: Record<string, unknown> | null
  created_at: string | null
}

export interface Subscription {
  id: string
  status: 'ACTIVE' | 'TRIALING' | 'PAST_DUE' | 'SUSPENDED' | 'CANCELLED'
  payment_gateway: string | null
  started_at: string | null
  trial_ends_at: string | null
  last_billed_at: string | null
  next_billing_at: string | null
  cancelled_at: string | null
  is_complimentary?: boolean
  is_complimentary_active?: boolean
  complimentary_ends_at?: string | null
  plan?: Plan
  events?: SubscriptionEvent[]
  created_at: string | null
  updated_at: string | null
}

export interface PaymentGatewayOption {
  key: string
  label: string
  payment_method: string
}

export interface Invoice {
  id: string
  gateway: string | null
  amount: string
  status: 'PENDING' | 'PROCESSING' | 'PAID' | 'EXPIRED' | 'FAILED' | 'CANCELLED'
  payment_method: 'pix' | 'credit_card' | 'boleto' | null
  external_id: string | null
  pix_code: string | null
  pix_qrcode: string | null
  invoice_url?: string | null
  awaiting_payment_method?: boolean
  due_date: string | null
  paid_at: string | null
  expires_at: string | null
  subscription?: Subscription
  created_at: string | null
  updated_at: string | null
}

export interface ConversationSummary {
  id: string
  title: string
  message_count: number | null
  last_message: string | null
  created_at: string | null
  updated_at: string | null
}

export interface AssistantMessage {
  id: string
  role: 'user' | 'assistant' | 'tool' | 'system'
  content: string
  tool_calls: Array<{ id: string; name: string; arguments: Record<string, unknown> }> | null
  tool_results: Array<{ id: string; name: string }> | null
  created_at: string | null
}

export interface Conversation {
  id: string
  title: string
  messages: AssistantMessage[]
  created_at: string | null
  updated_at: string | null
}

export interface Client {
  id: string
  name: string
  legal_name: string | null
  trade_name: string | null
  document: string
  state_registration: string | null
  email: string | null
  financial_email: string | null
  phone: string | null
  street: string | null
  number: string | null
  complement: string | null
  neighborhood: string | null
  city: string | null
  state: string | null
  zip: string | null
  plan_id: string | null
  plan?: Pick<FinancePlan, 'id' | 'name' | 'amount_cents' | 'periodicity'> | null
  is_active: boolean
  /** Tem cobrança vencida em aberto (calculado pela API). */
  is_delinquent?: boolean
  without_contract: boolean
  created_at: string | null
  updated_at: string | null
}

export interface ClientOrderVehicle {
  id: string
  plate: string
  brand: string | null
  model: string | null
}

export interface ClientOrderItem {
  id: number
  service_id: string | null
  plan_id: string | null
  name: string
  service_name: string
  pricing_type: FinancePlanPricingType | null
  unit_amount_cents: number
  unit_amount: string
  quantity: number
  line_total_cents: number
  line_total: string
  vehicles: ClientOrderVehicle[]
}

export type FiscalInvoiceChannel = 'email' | 'whatsapp' | 'app'

export interface ClientOrder {
  id: string
  client_id: string
  plan_id: string | null
  plan_name: string | null
  pricing_type: FinancePlanPricingType | null
  pricing_type_label?: string | null
  vehicle_ids: string[]
  due_day: number
  periodicity: BillingPeriodicity
  periodicity_label?: string
  total_cents: number
  total: string
  nfse_enabled: boolean
  nfse_channels: FiscalInvoiceChannel[]
  subscription_id: string | null
  items: ClientOrderItem[]
  created_at: string | null
  updated_at: string | null
}

export interface Driver {
  id: string
  client_id: string
  client?: Client
  vehicle_id?: string | null
  name: string
  document: string | null
  phone: string | null
  email: string | null
  cnh_number: string | null
  cnh_expires_at: string | null
  notes: string | null
  is_active: boolean
  created_at: string | null
  updated_at: string | null
}

export interface LinkedCatalogService {
  id: string
  name: string
  amount_cents: number
  amount: string
  estimated_minutes: number
}

export type ServiceCommissionType = 'percentage' | 'fixed'

export interface CatalogService {
  id: string
  name: string
  amount_cents: number
  amount: string
  /** Tempo estimado de execução, usado no agendamento da OS. */
  estimated_minutes: number
  /** Tipo de comissão: percentual ou valor fixo. */
  commission_type: ServiceCommissionType | null
  commission_type_label?: string | null
  /** Percentual em centésimos de ponto (100 = 1%) ou valor fixo em centavos. */
  commission_value: number
  /** Serviços sugeridos na OS quando este serviço é contratado no pedido do cliente. */
  linked_services?: LinkedCatalogService[]
  created_at: string | null
  updated_at: string | null
}

export interface Contract {
  id: string
  name: string
  body: string
  created_at: string | null
  updated_at: string | null
}

export type ContractSignatureStatus = 'pending' | 'signed'

/** none: sem assinatura · legacy: anterior às evidências · pending: manifesto não assinado · protected: manifesto assinado */
export type ContractEvidenceLevel = 'none' | 'legacy' | 'pending' | 'protected'

export type ContractSignatureMethod =
  | 'app_signature'
  | 'legacy_app_signature'
  | 'uploaded_document'
  | 'manual_attestation'

export interface ContractSignatureEvidence {
  id: string
  method: ContractSignatureMethod
  method_label: string
  signed_at: string | null
  document_version: number
  presented_document_sha256: string | null
  document_sha256: string | null
  signature_image_sha256: string | null
  manifest_sha256: string | null
  evidence_status: 'pending' | 'protected'
  key_id: string | null
  protected_at: string | null
  superseded_at: string | null
  superseded_reason: string | null
  consent_explicit: boolean
  consent_version: string | null
  signer_name: string | null
  signer_cpf_masked: string | null
  cpf_matches_client: boolean | null
  ip: string | null
  user_agent: string | null
  app_version: string | null
}

export type EvidenceVerificationStatus = 'valid' | 'integrity_failure' | 'missing' | 'inconclusive'

export interface EvidenceVerificationCheck {
  check: string
  status: EvidenceVerificationStatus
  detail: string
}

export interface EvidenceVerificationReport {
  signature_id: string | null
  status: EvidenceVerificationStatus
  checks: EvidenceVerificationCheck[]
}

export interface ClientContract {
  id: string
  contract_id: string | null
  contract_name: string | null
  valid_until: string | null
  signature_status: ContractSignatureStatus
  signature_status_label?: string
  signed_at: string | null
  signature_path: string | null
  signature_url: string | null
  document_path: string | null
  document_url: string | null
  document_name: string | null
  document_hash: string | null
  signature_hash: string | null
  signed_ip: string | null
  signed_user_agent: string | null
  signer_name: string | null
  signer_cpf: string | null
  signer_birth_date: string | null
  body: string
  document_version?: number
  evidence_level?: ContractEvidenceLevel
  evidence?: ContractSignatureEvidence | null
  created_at: string | null
  updated_at: string | null
}

export interface Stock {
  id: string
  name: string
  description: string | null
  is_active: boolean
  equipments_count?: number
  technicians_count?: number
  created_at: string | null
  updated_at: string | null
}

export type EquipmentStockMovementType =
  | 'entry'
  | 'transfer'
  | 'exit'
  | 'installation'
  | 'return'

export interface EquipmentStockMovement {
  id: string
  from_stock: Pick<Stock, 'id' | 'name'> | null
  to_stock: Pick<Stock, 'id' | 'name'> | null
  type: EquipmentStockMovementType
  type_label: string
  description: string
  moved_by: Pick<User, 'id' | 'name'> | null
  occurred_at: string
  created_at: string | null
}

export interface Equipment {
  id: string
  vehicle_id: string | null
  vehicle?: Vehicle
  stock_id?: string | null
  stock?: Pick<Stock, 'id' | 'name'> | null
  imei: string | null
  model: string | null
  line_number: string | null
  carrier: string | null
  is_active: boolean
  is_assigned: boolean
  traccar_status: string | null
  traccar_last_update: string | null
  created_at: string | null
  updated_at: string | null
}

/** Equipamento em estoque (sem veículo) com a última posição conhecida. */
export interface EquipmentLiveItem {
  id: string
  imei: string | null
  model: string | null
  line_number: string | null
  carrier: string | null
  online: boolean
  position: GpsPosition | null
}

/** Veículo de outro cliente associado (somente leitura) a um cliente. */
export interface SharedVehicle {
  id: string
  vehicle_id: string | null
  vehicle?: Vehicle | null
  owner_client_id: string | null
  shared_by: string | null
  created_at: string | null
}

export interface VehicleImage {
  id: string
  url: string
  path: string
  sort_order: number
}

export interface Vehicle {
  id: string
  client_id: string
  client?: Client
  equipment?: Equipment | null
  images?: VehicleImage[]
  alert_configs?: AlertConfig[]
  /** Redundância: clone do veículo com outro rastreador. */
  is_redundancy?: boolean
  /** Veículo principal, quando este registro é uma redundância. */
  primary_vehicle_id?: string | null
  /** Redundâncias (outros rastreadores) do veículo. */
  redundancies?: VehicleRedundancy[]
  plate: string
  chassis: string | null
  renavam: string | null
  brand: string | null
  model: string | null
  color: string | null
  year: number | null
  vehicle_type: number | null
  transmission: VehicleTransmission | null
  odometer: number | null
  max_speed_kmh: number | null
  speed_hysteresis_percent: number | null
  speed_min_duration_seconds: number | null
  average_consumption: number | null
  tank_capacity: number | null
  crlv_file: string | null
  crlv_file_url: string | null
  fipe_code: string | null
  fipe_model_year: string | null
  fipe_fuel: string | null
  fipe_reference_month: string | null
  fipe_value: string | null
  fipe_model: string | null
  fipe_brand: string | null
  fipe_score: number | null
  is_active: boolean
  created_at: string | null
  updated_at: string | null
}

export interface VehicleRedundancy {
  id: string
  equipment: Equipment | null
}

export type VehicleTransmission = 'manual' | 'automatic' | 'automated'
export interface EquipmentAssignmentEvent {
  id: string
  vehicle_id: string
  vehicle?: Vehicle
  equipment_id: string
  equipment?: Equipment
  previous_equipment_id: string | null
  previous_equipment?: Equipment | null
  event: 'installation' | 'removal' | 'swap'
  occurred_at: string
  notes: string | null
  created_at: string | null
}

export interface DeviceAlarm {
  code: string
  label: string
  severity: AlertSeverity
}

export interface CommandReportRow {
  id: string
  equipment_imei: string | null
  vehicle: string | null
  command_type: string
  command_label: string
  requested_at: string | null
  user: string | null
  ip_address: string | null
  status: string | null
  status_label: string
}

export interface CommandReport {
  rows: CommandReportRow[]
  count: number
}

export interface PositionReportRow {
  id: string
  gps_date: string | null
  gprs_date: string | null
  speed: number | null
  ignition: boolean | null
  driver: string | null
  gps_status: boolean | null
  gprs_status: string | null
  location: string | null
  address: string | null
  event_type: string | null
  output: string | null
  input: string | null
  package: string | null
  period_odometer: number | null
  period_horimeter: number | null
  onboard_horimeter: number | null
  onboard_odometer: number | null
  battery: number | null
  image: string | null
  voltage: number | null
  blocked: boolean | null
}

export interface PositionReport {
  vehicle: string
  rows: PositionReportRow[]
  count: number
}

export interface StopReportRow {
  vehicle_id: string
  vehicle: string
  total_stops: number
  total_stop_seconds: number
}

export interface StopReport {
  rows: StopReportRow[]
  count: number
}

export interface TripPoint {
  latitude: number
  longitude: number
  recorded_at: string | null
}

export interface TripLocation {
  latitude: number
  longitude: number
  address: string | null
}

export interface TripItem {
  id: string
  start_at: string | null
  end_at: string | null
  moving_seconds: number
  following_stop_seconds: number | null
  distance_meters: number
  origin: TripLocation | null
  destination: TripLocation | null
  driver: string | null
  points: TripPoint[]
}

export interface TripReportSummary {
  total_moving_seconds: number
  total_stopped_seconds: number
  total_ignition_on_seconds: number
  total_ignition_off_seconds: number
  total_distance_meters: number
  trips: number
}

export interface TripReport {
  vehicle: string
  summary: TripReportSummary
  trips: TripItem[]
}

export interface EventReportRow {
  id: string
  date: string
  plate: string | null
  vehicle: string
  max_speed_kmh: number | null
  excess_count: number
}

export interface EventReport {
  rows: EventReportRow[]
  count: number
}

export interface GpsPosition {
  id: string
  vehicle_id?: string | null
  latitude: number
  longitude: number
  recorded_at: string
  address?: string | null
  speed: number | null
  ignition: boolean | null
  battery: number | null
  heading: number | null
  altitude: number | null
  motion?: boolean | null
  odometer?: number | null
  hours?: number | null
  charging?: boolean | null
  external_power?: boolean | null
  protocol?: string | null
  valid?: boolean | null
  signal?: number | null
  satellites?: number | null
  voltage?: number | null
  blocked?: boolean | null
  alarms?: DeviceAlarm[]
  /** Trama Easytrack bruta (somente debug, perfil com detalhes do equipamento). */
  raw_frame?: string | null
}

export interface TrackingLiveVehicle {
  id: string
  /** Redundância: segundo rastreador do mesmo veículo (mesma placa). */
  is_redundancy?: boolean
  plate: string
  brand: string | null
  model: string | null
  color: string | null
  year: number | null
  vehicle_type: number | null
  client_id: string | null
  client?: Client | null
  equipment?: Equipment | null
  images?: VehicleImage[]
  driver?: { id: string; name: string } | null
  online: boolean
  position: GpsPosition | null
}

export interface TrackingShareLink {
  id: string
  token: string
  expires_at: string
  vehicles: Array<{ id: string; plate: string }>
}

/** Veículo exibido no link público de monitoramento (dados mínimos). */
export interface PublicTrackingVehicle {
  id: string
  plate: string
  brand: string | null
  model: string | null
  color: string | null
  vehicle_type: number | null
  online: boolean
  position: Pick<
    GpsPosition,
    'id' | 'latitude' | 'longitude' | 'address' | 'recorded_at' | 'speed' | 'heading' | 'ignition' | 'motion'
  > | null
}

export interface PublicTrackingShare {
  expires_at: string
  tenant: {
    name: string | null
    logo_url: string | null
    theme: { primary_color: string | null; secondary_color: string | null; font_family: string | null } | null
  }
  vehicles: PublicTrackingVehicle[]
}

export interface TrackingGatewayStatus {
  enabled: boolean
  configured: boolean
  base_url: string | null
}

export interface GeofencePoint {
  latitude: number
  longitude: number
}

export interface Geofence {
  id: string
  client_id: string | null
  client?: Client | null
  name: string
  description: string | null
  type: 'circle' | 'polygon'
  is_active: boolean
  center_latitude: number | null
  center_longitude: number | null
  radius_meters: number | null
  geometry: GeofencePoint[] | null
  bbox?: {
    min_lat: number | null
    max_lat: number | null
    min_lng: number | null
    max_lng: number | null
  }
  events_count?: number
  created_at: string | null
  updated_at: string | null
}

export interface GeofenceEvent {
  id: string
  type: 'entry' | 'exit'
  latitude: number
  longitude: number
  speed: number | null
  recorded_at: string | null
  processed_at: string | null
  meta?: Record<string, unknown> | null
  client_id?: string | null
  client?: Client | null
  vehicle_id?: string | null
  vehicle?: Vehicle | null
  geofence_id?: string | null
  geofence?: Geofence | null
  created_at: string | null
}

export interface PoiCategory {
  id: string
  name: string
  slug: string
  color: string | null
  is_active: boolean
  sort_order: number
}

export interface Poi {
  id: string
  client_id: string | null
  client?: Client | null
  category_id: string | null
  category?: PoiCategory | null
  name: string
  description: string | null
  latitude: number
  longitude: number
  address: string | null
  is_active: boolean
  created_at: string | null
  updated_at: string | null
}

export type AlertType =
  | 'speed'
  | 'ignition_on'
  | 'ignition_off'
  | 'sos'
  | 'offline'
  | 'online'
  | 'battery'
  | 'battery_tamper'
  | 'jamming'
  | 'geofence'
  | 'device_alarm'

export type AlertSeverity = 'low' | 'medium' | 'high' | 'critical'
export type AlertStatus = 'open' | 'acknowledged' | 'resolved'

export interface SpeedExcessEvent {
  started_at: string
  ended_at: string
  duration_seconds: number | null
  limit_kmh: number | null
  max_speed_kmh: number | null
  avg_speed_kmh: number | null
  distance_meters: number | null
  position_count: number | null
  start_latitude: number | null
  start_longitude: number | null
  end_latitude: number | null
  end_longitude: number | null
}

export interface Alert {
  id: string
  type: AlertType
  type_label?: string
  severity: AlertSeverity
  status: AlertStatus
  title: string
  description: string | null
  latitude: number | null
  longitude: number | null
  speed: number | null
  speed_kmh: number | null
  meta?: Record<string, unknown> | null
  speed_excess?: SpeedExcessEvent | null
  occurred_at: string | null
  acknowledged_at: string | null
  acknowledged_by?: { id: string; name: string } | null
  resolved_at: string | null
  vehicle_id?: string | null
  vehicle?: Vehicle | null
  client_id?: string | null
  client?: Client | null
  created_at: string | null
}

export interface AlertConfig {
  id: string
  name: string | null
  type: AlertType
  type_label?: string
  alarm_code?: string | null
  alarm_label?: string | null
  is_enabled: boolean
  notify_in_app: boolean
  notify_monitoring: boolean
  notify_email: boolean
  notify_push: boolean
  settings: {
    speed_limit_kmh?: number
    min_duration_seconds?: number
    offline_minutes?: number
    battery_threshold?: number
  }
  client_id?: string | null
  client?: Pick<Client, 'id' | 'name'> | null
  vehicle_id?: string | null
  vehicle?: Pick<Vehicle, 'id' | 'plate'> | null
  scope: 'all' | 'client' | 'vehicle'
  created_at?: string | null
  updated_at: string | null
}

export interface AlertDashboardVehicle {
  vehicle_id: string | null
  plate: string | null
  brand: string | null
  model: string | null
  total: number
}

export interface AlertDashboardStats {
  totals: { today: number; week: number; month: number }
  open_total: number
  critical_open_total: number
  by_type: Record<string, number>
  by_severity: Record<string, number>
  by_day: Record<string, number>
  top_vehicles: AlertDashboardVehicle[]
  critical_open: Alert[]
}

export interface MonitoringDashboardMetrics {
  vehicles: {
    total: number
    online: number
    offline_up_to_24h: number
    offline_24h_to_36h: number
    offline_over_36h: number
  }
  equipments: {
    active: number
    in_stock: number
  } | null
  chips: {
    in_stock: number
  } | null
  generated_at: string
}

export interface AppNotification {
  id: string
  type: string
  source?: string | null
  title: string
  body: string | null
  data?: Record<string, unknown> | null
  read_at: string | null
  alert?: Alert | null
  created_at: string | null
}

export interface ClientAlertConfigOption {
  type: string
  label: string
  description: string
  is_enabled: boolean
}

export interface AlertSoundGroup {
  type: string
  label: string
  description: string
  sound: string
}

export interface NotificationDelivery {
  id: string
  channel: 'in_app' | 'push' | 'email' | string
  channel_label: string
  status: 'sent' | 'delivered' | 'failed' | string
  status_label: string
  sent_at: string | null
  delivered_at: string | null
  error: string | null
}

export interface NotificationLog {
  id: string
  type: string
  source: string | null
  title: string
  body: string | null
  data?: Record<string, unknown> | null
  read_at: string | null
  clicked_at: string | null
  created_at: string | null
  user: { id: string; name: string; email: string | null } | null
  deliveries: NotificationDelivery[]
}

export type ServiceOrderStatus = 'open' | 'in_progress' | 'completed' | 'frustrated' | 'cancelled'
export type ServiceOrderPriority = 'low' | 'normal' | 'high' | 'urgent'

export interface ServiceOrderHistory {
  id: string
  action: string
  field: string | null
  old_value: string | null
  new_value: string | null
  meta?: Record<string, unknown> | null
  user?: Pick<User, 'id' | 'name'> | null
  created_at: string | null
}

export interface ServiceOrderItem {
  id: string
  service_id: string | null
  name: string
  quantity: number
  unit_amount_cents: number
  unit_amount?: string
  total_cents: number
  total?: string
}

export interface ServiceOrderPhoto {
  id: string
  url: string
  path: string
  sort_order: number
}

export interface ServiceOrderAttachment {
  id: string
  name: string
  mime_type: string | null
  size_bytes: number
  uploaded_by?: Pick<User, 'id' | 'name'> | null
  created_at: string | null
}

export interface UserWorkHour {
  weekday: number
  starts_at: string
  ends_at: string
}

export type ServiceOrderEquipmentTestAction = 'block' | 'unblock' | 'ignition' | 'location'
export type ServiceOrderEquipmentTestStatus = 'pending' | 'success' | 'failed'

export interface ServiceOrderEquipmentTest {
  id: string
  action: ServiceOrderEquipmentTestAction | string
  action_label?: string
  command_type: string | null
  status: ServiceOrderEquipmentTestStatus
  status_label?: string
  ignition?: boolean | null
  latitude?: number | null
  longitude?: number | null
  requested_at: string | null
  executed_at: string | null
  response?: Record<string, unknown> | null
  user?: Pick<User, 'id' | 'name'> | null
  equipment?: Pick<Equipment, 'id' | 'imei' | 'model'> | null
  created_at: string | null
}

export interface ServiceOrder {
  id: string
  number: number
  code: string
  status: ServiceOrderStatus
  status_label?: string
  priority: ServiceOrderPriority
  priority_label?: string
  client_id?: string | null
  client?: Pick<Client, 'id' | 'name'> | null
  vehicle_id?: string | null
  vehicle?: Pick<Vehicle, 'id' | 'plate' | 'brand' | 'model'> | null
  equipment_id?: string | null
  equipment?: Pick<Equipment, 'id' | 'imei' | 'model'> | null
  technician_id?: string | null
  technician?: Pick<User, 'id' | 'name'> | null
  address?: string | null
  /** Ponto de referência do endereço; pode ser um link do Google Maps. */
  address_reference?: string | null
  latitude?: number | null
  longitude?: number | null
  scheduled_start_at: string | null
  scheduled_end_at: string | null
  estimated_duration_minutes?: number | null
  estimated_travel_minutes?: number | null
  estimated_return_travel_minutes?: number | null
  travel_distance_meters?: number | null
  return_travel_distance_meters?: number | null
  description: string | null
  notes: string | null
  installation_location: string | null
  installation_location_photo_path: string | null
  installation_location_photo_url: string | null
  loan_term_required: boolean
  loan_term_text: string | null
  loan_term_accepted_at: string | null
  loan_term_accepted_text: string | null
  loan_term_signature_available: boolean
  loan_term_collected_by?: Pick<User, 'id' | 'name'> | null
  execution_notes: string | null
  cancellation_reason: string | null
  frustration_reason?: string | null
  items?: ServiceOrderItem[]
  items_total_cents?: number
  items_total?: string
  photos?: ServiceOrderPhoto[]
  attachments?: ServiceOrderAttachment[]
  billing?: FinanceBilling | null
  created_by?: Pick<User, 'id' | 'name'> | null
  completed_by?: Pick<User, 'id' | 'name'> | null
  cancelled_by?: Pick<User, 'id' | 'name'> | null
  frustrated_by?: Pick<User, 'id' | 'name'> | null
  completed_at: string | null
  cancelled_at: string | null
  frustrated_at?: string | null
  created_at: string | null
  updated_at: string | null
  histories?: ServiceOrderHistory[]
  checklists?: ServiceOrderChecklist[]
  equipment_tests?: ServiceOrderEquipmentTest[]
}

export type ServiceOrderKanban = Record<ServiceOrderStatus, ServiceOrder[]>

export type ChecklistType = 'initial' | 'final'
export type ChecklistAnswerType = 'text' | 'single_choice' | 'multiple_choice'
export type ChecklistPhotoRule = 'required' | 'optional' | 'none'
export type ServiceOrderChecklistStatus = 'pending' | 'completed'

export interface ChecklistQuestionOption {
  id: string
  label: string
  position: number
}

export interface ChecklistQuestion {
  id: string
  prompt: string
  answer_type: ChecklistAnswerType
  answer_type_label?: string
  photo_rule: ChecklistPhotoRule
  photo_rule_label?: string
  position: number
  options: ChecklistQuestionOption[]
}

export interface Checklist {
  id: string
  name: string
  description: string | null
  type: ChecklistType
  type_label?: string
  is_active: boolean
  questions_count?: number
  questions?: ChecklistQuestion[]
  created_at: string | null
  updated_at: string | null
}

export interface ServiceOrderChecklistPhoto {
  id: string
  original_name: string
  mime_type: string | null
  size_bytes: number
  created_at: string | null
}

export interface ServiceOrderChecklistAnswer {
  text_answer: string | null
  option_ids: string[]
  photos: ServiceOrderChecklistPhoto[]
  answered_at: string | null
  answered_by?: Pick<User, 'id' | 'name'> | null
}

export interface ServiceOrderChecklistQuestion {
  id: string
  prompt: string
  answer_type: ChecklistAnswerType
  answer_type_label?: string
  photo_rule: ChecklistPhotoRule
  photo_rule_label?: string
  position: number
  options: ChecklistQuestionOption[]
  answer: ServiceOrderChecklistAnswer | null
}

export interface ServiceOrderChecklist {
  id: string
  type: ChecklistType
  type_label?: string
  name: string
  description: string | null
  status: ServiceOrderChecklistStatus
  status_label?: string
  completed_at: string | null
  completed_by?: Pick<User, 'id' | 'name'> | null
  questions: ServiceOrderChecklistQuestion[]
}

export type CommissionStatus = 'forecast' | 'finalized' | 'cancelled'

export interface CommissionBreakdownItem {
  service_id: string | null
  service_name: string
  quantity: number
  base_amount_cents: number
  commission_type: ServiceCommissionType | null
  commission_value: number
  amount_cents: number
}

export interface Commission {
  id: string
  status: CommissionStatus
  status_label?: string
  base_amount_cents: number
  base_amount: string
  amount_cents: number
  amount: string
  breakdown?: CommissionBreakdownItem[]
  finalized_at: string | null
  service_order: {
    id: string
    number: number
    code: string
    status: ServiceOrderStatus
    status_label?: string
    client: Pick<Client, 'id' | 'name'> | null
  } | null
  technician?: Pick<User, 'id' | 'name'> | null
  created_at: string | null
  updated_at: string | null
}

export type BillingPeriodicity = 'monthly' | 'bimonthly' | 'quarterly' | 'semiannual' | 'annual'
export type FinanceSubscriptionStatus = 'active' | 'past_due' | 'suspended' | 'cancelled'
export type FinanceBillingStatus =
  | 'pending'
  | 'awaiting_payment'
  | 'paid'
  | 'overdue'
  | 'cancelled'
  | 'refunded'
export type FinancePaymentMethod = 'pix' | 'boleto' | 'credit_card'

export interface GatewayCredentialOption {
  value: string
  label: string
}

export interface GatewayCredentialField {
  name: string
  label: string
  type: string
  required?: boolean
  secret?: boolean
  hint?: string
  options?: GatewayCredentialOption[]
}

export interface PaymentGatewayCatalogItem {
  key: string
  label: string
  ready: boolean
}

export type CollectionReminderStage = 'before_due' | 'due_date' | 'overdue'

/** Régua de cobrança: avisos ao cliente antes, no dia e depois do vencimento. */
export interface FinanceCollectionSettings {
  is_active: boolean
  before_due_enabled: boolean
  before_due_days: number
  before_due_message: string
  due_date_enabled: boolean
  due_date_message: string
  overdue_enabled: boolean
  overdue_interval_days: number
  overdue_max_reminders: number | null
  overdue_message: string
  block_access_enabled: boolean
  block_access_after_days: number
  default_messages: Record<CollectionReminderStage, string>
  updated_at: string | null
}

/** Situação de acesso do cliente no portal (bloqueio por inadimplência). */
export interface FinancePortalAccess {
  blocked: boolean
  message: string | null
  overdue_count: number
  overdue_total_cents: number
  oldest_due_at: string | null
  billing_id: string | null
}

export interface PaymentGatewayConfig {
  gateway: string
  label: string
  is_active: boolean
  is_ready: boolean
  webhook_url: string
  tenant_uuid: string | null
  credential_schema: GatewayCredentialField[]
  credentials: Record<string, unknown>
  gateways: PaymentGatewayCatalogItem[]
}

export interface FinanceFiscalSettings {
  is_configured: boolean
  gateway_ready: boolean
  municipal_service_id: string | null
  municipal_service_code: string | null
  municipal_service_name: string | null
  service_description: string | null
  observations: string | null
  retain_iss: boolean
  taxes: {
    iss: number
    pis: number
    cofins: number
    csll: number
    inss: number
    ir: number
    nbsCode: string | null
    taxSituationCode: string | null
    taxClassificationCode: string | null
    operationIndicatorCode: string | null
    pisCofinsTaxStatus: string | null
  }
}

export interface MunicipalService {
  id: string
  description: string
  iss: number
}

export interface FinanceFiscalInvoice {
  id: string
  billing_id: string | null
  billing_code: string | null
  status: 'issuing' | 'processing' | 'authorized' | 'canceled' | 'error'
  status_label: string
  number: string | null
  amount_cents: number
  pdf_url: string | null
  xml_url: string | null
  error: string | null
  channels: FiscalInvoiceChannel[]
  deliveries: Partial<Record<FiscalInvoiceChannel, { sent: boolean; error: string | null }>>
  issued_at: string | null
  sent_at: string | null
  created_at: string | null
}

export interface VehicleDataProviderCatalogItem {
  key: string
  label: string
}

export interface VehicleDataConfig {
  provider: string
  label: string
  is_active: boolean
  is_ready: boolean
  credential_schema: GatewayCredentialField[]
  credentials: Record<string, unknown>
  providers: VehicleDataProviderCatalogItem[]
}

export interface VehicleData {
  plate: string
  brand: string | null
  model: string | null
  submodel: string | null
  version: string | null
  year: number | null
  model_year: number | null
  color: string | null
  chassis: string | null
  fuel: string | null
  transmission: string | null
  segment: string | null
  municipality: string | null
  uf: string | null
  situation: string | null
  fipe: VehicleFipe | null
  extra: Record<string, unknown> | null
}

export interface VehicleFipe {
  code: string | null
  model_year: string | null
  fuel: string | null
  reference_month: string | null
  value: string | null
  model: string | null
  brand: string | null
  score: number | null
}

export type FinancePlanPricingType = 'fixed' | 'per_vehicle'

export interface FinancePlan {
  id: string
  name: string
  description: string | null
  amount_cents: number
  amount: string
  pricing_type: FinancePlanPricingType
  pricing_type_label?: string
  periodicity: BillingPeriodicity
  periodicity_label?: string
  device_limit: number | null
  is_active: boolean
  created_at: string | null
  updated_at: string | null
}

export interface FinanceSubscription {
  id: string
  status: FinanceSubscriptionStatus
  status_label?: string
  client_id: string | null
  client?: Pick<Client, 'id' | 'name'> | null
  plan_id: string | null
  plan?: Pick<FinancePlan, 'id' | 'name' | 'amount_cents' | 'periodicity'> | null
  plan_name: string
  plan_price_cents: number
  plan_periodicity: BillingPeriodicity
  plan_periodicity_label?: string
  due_day: number
  block_on_overdue: boolean
  block_after_days: number
  next_billing_at: string | null
  last_billed_at: string | null
  started_at: string | null
  gateway_subscription_id: string | null
  cancelled_at: string | null
  created_at: string | null
  updated_at: string | null
}

export interface FinanceBilling {
  id: string
  number: number
  code: string
  status: FinanceBillingStatus
  status_label?: string
  payment_method: FinancePaymentMethod | null
  payment_method_label?: string | null
  client_id: string | null
  client?: Pick<Client, 'id' | 'name'> | null
  subscription_id: string | null
  service_order_id: string | null
  amount_cents: number
  amount: string
  discount_cents: number
  fine_cents: number
  interest_cents: number
  total_cents: number
  total: string
  paid_amount_cents: number | null
  due_at: string
  paid_at: string | null
  cancelled_at: string | null
  invoice_url: string | null
  bank_slip_url: string | null
  pix_qr_code: string | null
  pix_copy_paste: string | null
  description: string | null
  payment_gateway: string | null
  gateway_payment_id: string | null
  gateway_expires_at: string | null
  created_at: string | null
  updated_at: string | null
}

export interface FinanceClientOverview {
  plan: FinancePlan | null
  subscription: FinanceSubscription | null
  open_billing: FinanceBilling | null
  billings: FinanceBilling[]
}

export interface FinanceDashboardMetrics {
  mrr_cents: number
  mrr: string
  arr_cents: number
  arr: string
  active_clients: number
  active_subscriptions: number
  delinquent_clients: number
  month_revenue_received_cents: number
  month_revenue_received: string
  month_expected_cents: number
  month_expected: string
  open_amount_cents: number
  open_amount: string
}

export type FinanceReportType =
  | 'billings'
  | 'delinquency'
  | 'receipts'
  | 'subscriptions'
  | 'blocked_clients'

export interface FinanceReportResult {
  type: FinanceReportType | string
  rows: Array<Record<string, unknown>>
}

