import type { IAboutBranch } from "./IAboutBranch";

export interface ISocialMediaItem {
  icon: string;
  link: string;
  color: string;
}

export interface IContactInfo {
  email: string;
  phone: string;
  whatsapp: string;
  address: string;
}

export interface IFloatingWidgetsSettings {
  enabled?: boolean;
  whatsapp?: string;
  whatsapp_message?: string;
  phone?: string;
  show_badge?: boolean;
}

export interface ISettingsData {
  logo: string;
  header_logo?: string;
  footer_logo?: string;
  favicon: string;
  request_car_icon?: string;
  default_car_image?: string;
  site_name: string;
  footer_text: string;
  footer_description?: string;
  contact: IContactInfo; 
  social_media: ISocialMediaItem[];
  about_branches?: IAboutBranch[];
  floating_widgets?: IFloatingWidgetsSettings;
  calculator_default_interest_rate?: string | number;
}
