import  CategoryElementRenderer  from "../Renderer/CategoryElementRenderer";
import  ImageElementRenderer  from "../Renderer/ImageElementRenderer";
import  LogoElementRenderer  from "../Renderer/LogoElementRenderer";
import  RectangleElementRenderer  from "../Renderer/RectangleElementRenderer";
import  TextElementRenderer  from "../Renderer/TextElementRenderer";
import  TitleElementRenderer  from "../Renderer/TitleElementRenderer";
import  WebsiteElementRenderer  from "../Renderer/WebsiteElementRenderer";


export const ELEMENT_COMPONENTS = {
    title: TitleElementRenderer,
    category: CategoryElementRenderer,
    website: WebsiteElementRenderer,
    logo: LogoElementRenderer,
    image: ImageElementRenderer,
    rectangle: RectangleElementRenderer,
    text: TextElementRenderer,
};